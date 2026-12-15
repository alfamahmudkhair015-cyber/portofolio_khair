<?php

namespace App\Http\Controllers;

use App\Models\Message;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'sender_name' => 'required|string|min:3|max:100',
            'sender_email' => 'required|email|max:255',
            'subject' => 'required|string|min:3|max:150',
            'body' => 'required|string|min:10|max:2000',
        ]);

        Message::create($data);

        return redirect()->route('contact')->with('success', 'Terima kasih! Pesanmu sudah terkirim.');
    }
}
