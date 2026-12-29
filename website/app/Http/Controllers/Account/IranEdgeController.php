<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\IranEdgeOrder;
use App\Services\Cloud\IranCdnApi;
use App\Services\Cloud\IranEdgeSales;
use App\Services\Cloud\IranObjectsApi;
use App\Services\Customer\PersianCloudSales;
use App\Services\Finance\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class IranEdgeController extends Controller
{
    public function __construct(private IranEdgeSales $sales, private IranCdnApi $cdnApi, private IranObjectsApi $storageApi) {}

    private function market(): void
    {
        abort_unless(PersianCloudSales::allows() && !session()->has('impersonator_id'), 404);
    }

    private function owner(bool $forPurchase = false): Customer
    {
        $this->market();
        $user = auth('customer')->user();
        abort_unless($user instanceof Customer && $user->isActive() && IranEdgeSales::installed()
            && (!$forPurchase || IranEdgeSales::customerCanPay($user)),404);
        return $user;
    }

    private function page(string $view, array $data)
    {
        if (str_starts_with($view, 'account.')) {
            $data += AccountController::shell('iran-edge');
        }
        return response()->view($view,$data)->header('Cache-Control','private, no-store, max-age=0')
            ->header('Vary','Cookie')->header('Referrer-Policy','same-origin');
    }

    private function offers(): array
    {
        $result = [];
        foreach (IranEdgeSales::SKUS as $sku) {
            $result[$sku] = ['price'=>IranEdgeSales::unit($sku),'open'=>IranEdgeSales::accepting($sku)];
        }
        return $result;
    }

    public function storage() { return $this->catalogue('objects'); }
    public function cdn() { return $this->catalogue('cdn'); }

    private function catalogue(string $sku)
    {
        $this->market();
        return $this->page('pages.iran-edge',['sku'=>$sku,'offers'=>$this->offers()]);
    }

    private function find(Customer $user, int $id): IranEdgeOrder
    {
        return IranEdgeOrder::where('customer_id',$user->id)->findOrFail($id);
    }

    private function home(string $sku)
    {
        return redirect()->to(lroute('account.iran-edge.index').'?product='.$sku.'#order');
    }

    public function index(Request $request)
    {
        $user = $this->owner();
        $sku = $request->query('product') === 'cdn' ? 'cdn' : 'objects';
        $quote = session('edge_quote');
        if (($quote['expires'] ?? 0) <= time() || ($quote['quote']['customer_id'] ?? 0) !== (int)$user->id) {
            session()->forget('edge_quote');
            $quote = null;
        }
        $challenge = session('edge_proof');
        if (($challenge['owner'] ?? 0) !== (int)$user->id || ($challenge['until'] ?? 0) <= time()) {
            $challenge = null;
        }
        return $this->page('account.iran-edge', [
            'orders'=>IranEdgeOrder::where('customer_id',$user->id)->latest('id')->simplePaginate(12),
            'offers'=>$this->offers(), 'canBuy'=>IranEdgeSales::customerCanPay($user), 'sku'=>$sku,
            'pending'=>!$request->boolean('edit') && ($quote['quote']['sku'] ?? null) === $sku ? $quote : null,
            'proof'=>$challenge, 'balance'=>app(Wallet::class)->balanceOf($user->id),
        ]);
    }

    public function proof(Request $request)
    {
        $user = $this->owner(true);
        $data = $request->validate(['domain'=>'required|string|max:238','origin'=>'required|ipv4']);
        $domain = strtolower(trim($data['domain']));
        session()->forget(['edge_quote','edge_proof']);
        try {
            if (!filter_var($data['origin'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
                throw new \RuntimeException();
            }
            $value = $this->cdnApi->challenge($user, $domain);
        } catch (Throwable) {
            return $this->home('cdn')->withErrors('زیردامنه و نشانی عمومی سرور اصلی را بررسی کنید.');
        }
        session()->put('edge_proof',['value'=>$value,'origin'=>$data['origin'],'domain'=>$domain,
            'owner'=>(int)$user->id,'until'=>time()+86400]);
        return $this->home('cdn');
    }

    public function quote(Request $request)
    {
        $user = $this->owner(true);
        session()->forget('edge_quote');
        $data = $request->validate(['sku'=>'required|in:objects,cdn','label'=>'nullable|string|max:64',
            'domain'=>'nullable|string|max:238','origin'=>'nullable|ipv4','renew'=>'nullable|integer|min:1']);
        $renew = isset($data['renew']) ? $this->find($user,(int)$data['renew']) : null;
        $sku = $data['sku'];
        abort_unless(IranEdgeSales::accepting($sku), 404);
        try {
            $quote = $this->sales->quote($user,$sku,$data,$renew);
        } catch (Throwable $e) {
            Log::notice('Managed service quote unavailable',['sku'=>$sku,'type'=>get_class($e)]);
            return $this->home($sku)->withErrors($renew
                ? 'تمدید در هفت روز آخر و پس از تأیید وضعیت سرویس امکان‌پذیر است. مبلغی برداشت نشد.'
                : ($sku === 'objects' ? 'نام فضا یا ظرفیت قابل تأیید نیست. نام متفاوتی انتخاب کنید یا کمی بعد دوباره تلاش کنید. مبلغی برداشت نشد.'
                    : 'مالکیت زیردامنه، دسترسی به مقصد یا ظرفیت سرویس تأیید نشد. رکورد TXT را بررسی کنید. مبلغی برداشت نشد.'));
        }
        session()->put('edge_quote',['quote'=>$quote,'token'=>bin2hex(random_bytes(16)),'expires'=>time()+300]);
        return $this->home($sku);
    }

    public function pay(Request $request)
    {
        $user = $this->owner(true);
        $valid = $request->validate(['confirm'=>'accepted','token'=>'required|string|size:32']);
        $offer = session('edge_quote');
        if (!$offer || $offer['expires']<=time() || !hash_equals($offer['token'],$valid['token'])
            || $offer['quote']['customer_id'] !== (int)$user->id) {
            return $this->home('objects')->withErrors('این تأییدیه منقضی یا استفاده شده است. سفارش‌ها را بررسی کنید.');
        }
        session()->forget('edge_quote');
        $sku = $offer['quote']['sku'];
        try {
            $order = $this->sales->checkout($user,$offer['quote'],$offer['token']);
        } catch (Throwable $e) {
            Log::warning('Managed checkout not confirmed',['sku'=>$sku,'type'=>get_class($e)]);
            return $this->home($sku)->withErrors('پرداخت تأیید نشد. پیش از تلاش دوباره، سفارش‌ها و موجودی کیف پول را بررسی کنید.');
        }
        // Only the scheduled worker performs upstream writes, after the debit commits.
        session()->forget('edge_proof');
        return redirect()->to(lroute('account.iran-edge.show',$order->id))
            ->with('edge_success',$offer['quote']['renew'] ? 'سرویس برای ۳۰ روز تمدید شد.' : 'پرداخت ثبت شد. تحویل خودکار در حال انجام است.');
    }

    public function show(int $order)
    {
        $user = $this->owner();
        $row = $this->find($user,$order);
        $files = [];
        $alias = null;
        $unavailable = false;
        if ($row->usable()) {
            try {
                if ($row->sku === 'objects') {
                    $files = $this->storageApi->files($row);
                    $row->refresh();
                } else {
                    $alias = $this->cdnApi->alias($row);
                }
            } catch (Throwable) {
                $unavailable = true;
            }
        }
        return $this->page('account.iran-edge-show', [
            'order'=>$row,'alias'=>$alias,'files'=>$files,'unavailable'=>$unavailable,
            'renew'=>IranEdgeSales::customerCanPay($user) && $row->usable()
                && $row->paid_until->lte(now()->addDays(7)) && IranEdgeSales::accepting($row->sku),
        ]);
    }

    private function storageOrder(int $id): IranEdgeOrder
    {
        $row = $this->find($this->owner(),$id);
        abort_unless($row->usable() && $row->sku === 'objects',404);
        return $row;
    }

    public function upload(Request $request,int $order)
    {
        $row = $this->storageOrder($order);
        $raw = $request->isMethod('PUT');
        if ($raw) {
            $length = $request->headers->get('Content-Length');
            $name = rawurldecode((string)$request->headers->get('X-Upload-Name'));
            abort_unless($request->headers->get('Content-Type') === 'application/octet-stream'
                && is_string($length) && ctype_digit($length) && (int)$length > 0
                && (int)$length <= IranObjectsApi::CHUNK_BYTES && strlen($name)<=255,422);
            $id = $request->headers->get('X-Upload-Id');
            $size = $request->headers->get('X-Upload-Size');
            $offset = $request->headers->get('X-Upload-Offset');
            if ($id !== null || $size !== null || $offset !== null) {
                abort_unless(is_string($id) && preg_match('/\A[a-f0-9]{32}\z/', $id)
                    && is_string($size) && preg_match('/\A[1-9][0-9]{0,7}\z/', $size)
                    && is_string($offset) && preg_match('/\A(?:0|[1-9][0-9]{0,7})\z/', $offset), 422);
            }
        } else {
            $request->validate(['file'=>'required|file|max:2048']);
        }
        try {
            if ($raw) {
                $stream = $request->getContent(true);
                try {
                    if ($id !== null) {
                        $complete = $this->storageApi->uploadChunk($row,$name,$stream,(int)$length,$id,(int)$offset,(int)$size);
                        return response()->noContent($complete ? 204 : 202);
                    }
                    $this->storageApi->uploadStream($row,$name,$stream,(int)$length);
                } finally { if (is_resource($stream)) { fclose($stream); } }
                return response()->noContent();
            }
            $this->storageApi->upload($row,$request->file('file'));
        } catch (Throwable) {
            if ($raw) { return response()->json(['message'=>'بارگذاری تأیید نشد. فهرست را تازه کنید.'],422); }
            return back()->withErrors('بارگذاری تأیید نشد. نام، اندازه و فضای باقی‌مانده را بررسی کنید.');
        }
        return back()->with('edge_success','فایل بارگذاری شد.');
    }

    public function download(int $order,string $key)
    {
        $row = $this->storageOrder($order);
        try { return $this->storageApi->download($row,$key); }
        catch (Throwable) { return back()->withErrors('دریافت فایل انجام نشد. سهمیهٔ دانلود و دسترسی فایل را بررسی کنید.'); }
    }

    public function remove(Request $request,int $order,string $key)
    {
        $row = $this->storageOrder($order);
        $request->validate(['confirm'=>'accepted']);
        try { $this->storageApi->delete($row,$key); }
        catch (Throwable) { return back()->withErrors('حذف تأیید نشد. فهرست را دوباره بررسی کنید.'); }
        return back()->with('edge_success','فایل حذف شد.');
    }
}
