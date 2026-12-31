<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/** Keep the bank-accounts URL on the same checks, audit and rate limit as the older URL. */
class BankCardRevealController extends Controller
{
    public function __invoke(Request $request, Customer $customer, BankAccount $bankAccount, CustomerController $customers): JsonResponse
    {
        return $customers->revealCard($request, $customer, $bankAccount);
    }
}
