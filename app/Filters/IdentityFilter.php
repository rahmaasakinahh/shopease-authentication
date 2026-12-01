<?php
namespace App\Filters;
use App\Services\AccountSecurity;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\{RequestInterface,ResponseInterface};
class IdentityFilter implements FilterInterface
{
    public function before(RequestInterface $request,$arguments=null)
    {
        if ($request instanceof \CodeIgniter\HTTP\IncomingRequest) (new AccountSecurity())->restore();
    }
    public function after(RequestInterface $request,ResponseInterface $response,$arguments=null)
    {
        if ($response !== service('response')) foreach(service('response')->getCookies() as $cookie) $response->setCookie($cookie);
        $response->setHeader('Cache-Control','no-store, private');
        return $response;
    }
}
