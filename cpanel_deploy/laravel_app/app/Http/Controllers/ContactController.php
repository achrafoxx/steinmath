<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\PageSeo;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show()
    {
        $seo = PageSeo::forPage('contact');
        $settings = SiteSetting::getSettings();

        return view('pages.contact', compact('seo', 'settings'));
    }

    public function send(Request $request)
    {
        // Anti-spam Honeypot Check: bots auto-fill hidden fields
        if ($request->filled('website_hp')) {
            // Silently return success to fool the bot without saving
            return back()->with('success', 'Votre message a été envoyé avec succès.');
        }

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'email'   => ['required', 'email:rfc', 'max:150'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'name.required'    => 'Votre nom est obligatoire.',
            'email.required'   => 'Votre adresse e-mail est obligatoire.',
            'email.email'      => 'Veuillez entrer une adresse e-mail valide.',
            'message.required' => 'Votre message est obligatoire.',
            'message.min'      => 'Votre message doit contenir au moins 10 caractères.',
        ]);

        // Input Sanitization to prevent stored XSS
        $sanitized = [
            'name'    => trim(strip_tags($validated['name'])),
            'email'   => trim(filter_var($validated['email'], FILTER_SANITIZE_EMAIL)),
            'subject' => !empty($validated['subject']) ? trim(strip_tags($validated['subject'])) : null,
            'message' => trim(strip_tags($validated['message'])),
        ];

        ContactMessage::create($sanitized);

        return back()->with('success', 'Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.');
    }
}
