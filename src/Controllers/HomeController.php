<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;

/**
 * Home Controller
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     3.0.0
 */
class HomeController extends BaseController
{
  //---------------------------------------------------------------------------
  /**
   * Execute the controller logic.
   *
   * @return void
   */
  public function execute(): void {
    // Anonymous visitors keep the welcome-only page. Logged-in users get the
    // dashboard; a failure in the service surfaces like any other page error.
    if (!$this->isLoggedIn()) {
      $this->render('home');
      return;
    }

    $this->render('home', [
      'dashboard'  => $this->dashboardService->build(),
      'chartJsUrl' => 'public/addons/chart.js/' . (string) constant('CHARTJS_VER') . '/chart.umd.min.js',
    ]);
  }
}
