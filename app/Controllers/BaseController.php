<?php
namespace App\Controllers;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
abstract class BaseController extends Controller
{
    protected $helpers = ['url','form','shop'];
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }
    protected function go(string $name, string $message = '', bool $error = false, ...$params)
    {
        return redirect()->to(url_to($name, ...$params))->with($error ? 'error' : 'success', $message);
    }
    protected function invalid()
    {
        return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
    }
}
