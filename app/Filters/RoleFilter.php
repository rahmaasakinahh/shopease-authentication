<?php
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper(['url','form','shop']);
        if (!session('uid')) return redirect()->to(url_to('login'))->withCookies()->with('error',session()->getFlashdata('error') ?: 'Masuk terlebih dahulu.');
        if ($arguments && !in_array(session('role'), $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody(view('errors/denied',['title'=>'Akses ditolak']));
        }
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
