<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class WAConnectionController extends Controller
{
    public function index() {
        return view('koneksi.index');
    }

    public function edit() {
        return view('koneksi.edit');
    }

    public function indexStep1() {
        return view('koneksi.step-qr');
    }

    public function indexStep2() {
        return view('koneksi.step-pilih-kontak');
    }

    public function indexStep3() {
        return view('koneksi.step-selesai');
    }
}
