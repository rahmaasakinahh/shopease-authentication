<?php
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\{RequestInterface,ResponseInterface};
class GuestFilter implements FilterInterface
{
    public function before(RequestInterface $request,$arguments=null)
    {
        helper('url');
        if(session('uid')) return redirect()->to(url_to(session('role')==='customer'?'home':'panel'))->withCookies();
    }
    public function after(RequestInterface $request,ResponseInterface $response,$arguments=null) {}
}
