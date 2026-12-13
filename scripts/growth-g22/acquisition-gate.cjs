'use strict';

function evaluate(input) {
  // Advisory only. No account, payment, ad API or launch action is available here.
  const allowedDestination = "https://servernet.cloud/vps/hourly";
  const flags = ["ownerApprovedExactPilot","googlePurchaseAccepted","googleCtaAccepted","datedFxAndNetValueAccepted","marginAndDeliveryAccepted","attributionReconciled","completeCostCoverage","completeDeliveryCoverage","fullMatureCohort","currentSpendReconciled"];
  if (!input || input.destination !== allowedDestination || input.currency !== "IRT")
    return "BLOCKED_SCOPE";
  if (flags.some(k => input[k] !== true)) return "BLOCKED_EVIDENCE";
  const keys = ["ownerCap","prior30dNetContribution","dailyCap","spent","committedUnbilled","todaySpent","todayCommitted","matureSpend","matureNetContribution","matureDelivered","nextMaxCommitment"];
  if (keys.some(k => !Number.isSafeInteger(input[k])) ||
      keys.filter(k => !["prior30dNetContribution","matureNetContribution"].includes(k)).some(k => input[k] < 0))
    return "BLOCKED_INPUT";
  const x = Object.fromEntries(keys.map(k => [k, BigInt(input[k])]));
  // Proposal: risk at most one quarter of reconciled previous 30-day contribution.
  const economicCap = x.prior30dNetContribution / 4n;
  const cap = economicCap < x.ownerCap ? economicCap : x.ownerCap;
  if (cap <= 0n || x.dailyCap <= 0n || x.dailyCap > cap / 10n || x.nextMaxCommitment <= 0n)
    return "BLOCKED_CAP";
  if (x.todaySpent > x.spent || x.todayCommitted > x.committedUnbilled || x.matureSpend > x.spent)
    return "BLOCKED_RECONCILIATION";
  if (x.spent + x.committedUnbilled + x.nextMaxCommitment > cap ||
      x.todaySpent + x.todayCommitted + x.nextMaxCommitment > x.dailyCap)
    return "STOP_CAP";
  // A mature cohort must repay acquisition from delivered, net contribution,
  // not gross invoices, wallet funding, undelivered sales or FX windfalls.
  if (x.matureSpend > 0n && (x.matureDelivered === 0n || x.matureNetContribution <= x.matureSpend))
    return "STOP_UNPROFITABLE";
  if (x.matureSpend === 0n && (x.matureDelivered !== 0n || x.matureNetContribution !== 0n))
    return "BLOCKED_RECONCILIATION";
  return "REVIEW_ONLY";
}

function selfTest(evaluate) {
  const clean = {destination:"https://servernet.cloud/vps/hourly",currency:"IRT",
    ownerApprovedExactPilot:true,googlePurchaseAccepted:true,googleCtaAccepted:true,
    datedFxAndNetValueAccepted:true,marginAndDeliveryAccepted:true,attributionReconciled:true,
    completeCostCoverage:true,completeDeliveryCoverage:true,fullMatureCohort:true,currentSpendReconciled:true,
    ownerCap:1000,prior30dNetContribution:4000,dailyCap:100,spent:300,committedUnbilled:20,
    todaySpent:20,todayCommitted:10,matureSpend:200,matureNetContribution:300,matureDelivered:2,nextMaxCommitment:50};
  const cases = [
    ["eligible only for human review",{},"REVIEW_ONLY"],
    ["no explicit approval",{ownerApprovedExactPilot:false},"BLOCKED_EVIDENCE"],
    ["Google receipt absent",{googlePurchaseAccepted:false},"BLOCKED_EVIDENCE"],
    ["CTA receipt absent",{googleCtaAccepted:false},"BLOCKED_EVIDENCE"],
    ["FX absent",{datedFxAndNetValueAccepted:false},"BLOCKED_EVIDENCE"],
    ["margin unknown",{marginAndDeliveryAccepted:false},"BLOCKED_EVIDENCE"],
    ["attribution unknown",{attributionReconciled:false},"BLOCKED_EVIDENCE"],
    ["supplier cost missing",{completeCostCoverage:false},"BLOCKED_EVIDENCE"],
    ["delivery unknown",{completeDeliveryCoverage:false},"BLOCKED_EVIDENCE"],
    ["incomplete observation",{fullMatureCohort:false},"BLOCKED_EVIDENCE"],
    ["spend reconciliation stale",{currentSpendReconciled:false},"BLOCKED_EVIDENCE"],
    ["scope changed",{destination:"https://servernet.cloud/gpu"},"BLOCKED_SCOPE"],
    ["currency mismatch",{currency:"USD"},"BLOCKED_SCOPE"],
    ["no approved cap",{ownerCap:0},"BLOCKED_CAP"],
    ["economic ceiling lower",{prior30dNetContribution:1000},"BLOCKED_CAP"],
    ["daily cap too high",{dailyCap:101},"BLOCKED_CAP"],
    ["no headroom estimate",{nextMaxCommitment:0},"BLOCKED_CAP"],
    ["unsafe number",{spent:Number.MAX_SAFE_INTEGER+1},"BLOCKED_INPUT"],
    ["negative spend",{spent:-1},"BLOCKED_INPUT"],
    ["unknown cost",{matureSpend:null},"BLOCKED_INPUT"],
    ["noninteger money",{todaySpent:1.2},"BLOCKED_INPUT"],
    ["today exceeds total",{todaySpent:301},"BLOCKED_RECONCILIATION"],
    ["committed amount missing from total",{todayCommitted:21},"BLOCKED_RECONCILIATION"],
    ["cohort cost exceeds total",{matureSpend:301},"BLOCKED_RECONCILIATION"],
    ["total cap including commitment",{spent:940},"STOP_CAP"],
    ["daily cap including commitment",{todaySpent:41},"STOP_CAP"],
    ["no successful deliveries",{matureDelivered:0},"STOP_UNPROFITABLE"],
    ["break even",{matureNetContribution:200},"STOP_UNPROFITABLE"],
    ["negative delivered contribution",{matureNetContribution:-10},"STOP_UNPROFITABLE"],
    ["unattributed delivery",{matureSpend:0},"BLOCKED_RECONCILIATION"],
    ["zero mature spend and revenue",{matureSpend:0,matureDelivered:0,matureNetContribution:0},"REVIEW_ONLY"],
    ["exact daily ceiling",{todaySpent:40},"REVIEW_ONLY"],
    ["exact total ceiling",{spent:930},"REVIEW_ONLY"],
    ["overflow-safe sum",{ownerCap:Number.MAX_SAFE_INTEGER,prior30dNetContribution:Number.MAX_SAFE_INTEGER,dailyCap:100,spent:Number.MAX_SAFE_INTEGER,committedUnbilled:1,todayCommitted:1},"STOP_CAP"]
  ];
  for (const [label, patch, expected] of cases) {
    const actual = evaluate({...clean,...patch});
    if (actual !== expected) throw new Error(label+": "+actual+" != "+expected);
  }
  if (evaluate(null)!=="BLOCKED_SCOPE") throw new Error("null input");
  return cases.length+1;
}

if (require.main === module) console.log(`Synthetic tests passed: ${selfTest(evaluate)}`);
module.exports = {evaluate, selfTest};
