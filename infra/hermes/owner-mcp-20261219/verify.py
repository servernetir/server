import json,runpy,sys
m=runpy.run_path(sys.argv[1])
a=m['adapt']
p=m['protect']
r={"messages":[{"role":"assistant","reasoning_content":"test","tool_calls":[1]},{"role":"tool","content":"ok"}]}
assert a(r,"https://other.invalid/v1")==None
assert a(r,"https://servernet.cloud/v1")["request"]["messages"]==[{"role":"assistant","tool_calls":[1]},r['messages'][1]]
assert 'reasoning_content' in r['messages'][0]
s={'subject':'test','messages':[{'body':'password sample'},{'body':'note','internal':True},{'body':'help me'}]}
t='mcp__snconsole__admin_ticket'
v=p(t,{},lambda:json.dumps({'result':json.dumps(s)}))
assert 'sample' not in v and 'note' not in v and 'help me' in v
assert 'error' in p(t,{},lambda:'invalid')
assert 'error' in p('mcp__servernet_ops__api_request',{'target':'whm-ir','module':'Tickets'},lambda:'bad')
assert p('mcp__servernet_ops__api_request',{'target':'whm-ir','module':'DomainInfo'},lambda:'ok')=='ok'
print("7 checks OK")
