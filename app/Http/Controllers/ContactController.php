<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            // Site public en français (l'app Laravel reste en `en` par défaut).
            'required' => 'Ce champ est obligatoire.',
            'email' => "Cette adresse e-mail n'est pas valide, par exemple : nom@exemple.sn.",
            'max' => 'Ce texte est trop long (:max caractères au maximum).',
            'string' => 'Ce champ doit contenir du texte.',
        ]);

        ContactMessage::create($data);

        return redirect()->route('site.contact')->with('contactSent', true);
    }
}
