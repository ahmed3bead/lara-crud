<?php

/*
 * BaseController extends the host application's App\Http\Controllers\Controller.
 * The test suite has no application, so it gets this stand-in.
 */

namespace App\Http\Controllers;

if (!class_exists(Controller::class, false)) {
    abstract class Controller extends \Illuminate\Routing\Controller
    {
    }
}
