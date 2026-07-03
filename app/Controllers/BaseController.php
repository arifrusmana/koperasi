<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Models\NotifModel;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon class instantiation.
     *
     * @var list<string>
     */
    protected $helpers = ['url', 'form', 'fungsi'];

    /**
     * Shared data passed to all views (replaces CI2's $this->data)
     *
     * @var array
     */
    protected array $data = [];

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        $session = session();

        // Set common data for views
        $this->data['u_name']        = $session->get('u_name') ?? '';
        $this->data['level']         = $session->get('level') ?? '';
        $this->data['isi']           = '';
        $this->data['judul_browser'] = '';
        $this->data['judul_utama']   = '';
        $this->data['judul_sub']     = '';
        $this->data['link_aktif']    = '';
        $this->data['css_files']     = [];
        $this->data['js_files']      = [];
        $this->data['js_files2']     = [];

        // Notifikasi (hanya jika sudah login)
        if ($session->get('login')) {
            $notifModel = new NotifModel();
            $notif = [];
            $notif['notif_tempo'] = [];
            $level = $session->get('level');
            if ($level === 'operator' || $level === 'admin') {
                $notif['notif_tempo'] = $notifModel->getDataTempo();
            }
            $notif['notif_pengajuan'] = $notifModel->getPengajuan();
            $this->data['notif_v'] = view('notifikasi_v', $notif);
        } else {
            $this->data['notif_v'] = '';
        }
    }
}
