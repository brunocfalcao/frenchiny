<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Frenchiny — Réglages IA</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #F6F3EC; color: #131B29; margin: 0; padding: 32px 20px; }
        .wrap { max-width: 900px; margin: 0 auto; }
        h1 { font-size: 28px; margin: 0 0 6px; letter-spacing: -0.4px; }
        .subtitle { color: #586475; margin: 0 0 24px; font-size: 15px; }
        .banner { background: #E5F4ED; color: #116346; border: 1.5px solid #157F58; border-radius: 14px; padding: 12px 16px; font-weight: 600; margin-bottom: 20px; }
        .card { background: #FFFFFF; border: 1.5px solid #E4DDD1; border-radius: 20px; padding: 22px; margin-bottom: 20px; }
        .card h2 { font-size: 18px; margin: 0 0 14px; }
        .kicker { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #586475; margin-bottom: 4px; }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; }
        .slot { background: #FAF8F3; border: 1.5px solid #E4DDD1; border-radius: 14px; padding: 16px; }
        .slot h3 { font-size: 14px; text-transform: uppercase; letter-spacing: 0.6px; color: #173FA8; margin: 0 0 12px; }
        label { display: block; font-size: 13px; font-weight: 600; color: #131B29; margin: 10px 0 4px; }
        select, input[type="text"], input[type="password"] {
            width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1.5px solid #D8D0C2; border-radius: 10px;
            background: #FFFFFF; color: #131B29; font-size: 14px;
        }
        .pill { display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; margin-left: 6px; }
        .pill-ok { background: #E5F4ED; color: #157F58; }
        .pill-miss { background: #FCECE9; color: #C84332; }
        .hint { font-size: 12px; color: #586475; margin-top: 4px; }
        .actions { display: flex; justify-content: flex-end; margin-top: 24px; }
        button {
            background: #1D4ED8; color: #FFFFFF; border: none; border-radius: 14px; padding: 14px 26px;
            font-size: 16px; font-weight: 700; cursor: pointer;
        }
        button:hover { background: #173FA8; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="kicker">FRENCHINY · SERVEUR LOCAL</div>
    <h1>Réglages des modèles IA</h1>
    <p class="subtitle">Définis les clés API, les modèles (GPT 6.2-Sol, Haiku 5.5, Gemini Hydrogen…), le niveau d’effort et le secours pour chaque usage.</p>

    @if (session('status'))
        <div class="banner">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('web.settings.update') }}">
        @csrf

        <div class="card">
            <div class="kicker">CLÉS API DES FOURNISSEURS</div>
            <h2>Clés principales (chiffrées sur le serveur)</h2>
            <div class="grid-2">
                @foreach ($summary['providers'] as $code => $provider)
                    <div>
                        <label for="key-{{ $code }}">
                            {{ $provider['label'] }}
                            @if ($provider['has_key'])
                                <span class="pill pill-ok">{{ $provider['masked_key'] }}</span>
                            @else
                                <span class="pill pill-miss">Absente</span>
                            @endif
                        </label>
                        <input id="key-{{ $code }}" type="password" name="provider_keys[{{ $code }}]" placeholder="Coller une nouvelle clé pour remplacer…" autocomplete="off">
                    </div>
                @endforeach
            </div>
        </div>

        @php
            $laneMeta = [
                'text' => ['kicker' => 'TEXTE & SERVEUR', 'title' => 'Phrases, Mot du jour & explications'],
                'voice' => ['kicker' => 'VOIX', 'title' => 'Lecture audio des phrases'],
                'images' => ['kicker' => 'IMAGES', 'title' => 'Illustrations & visuels'],
            ];
            $allModels = [];
            foreach ($summary['providers'] as $pCode => $p) {
                $allModels[$pCode] = $p['models'];
            }
        @endphp

        @foreach ($laneMeta as $cap => $meta)
            <div class="card">
                <div class="kicker">{{ $meta['kicker'] }}</div>
                <h2>{{ $meta['title'] }}</h2>
                <div class="grid-2">
                    @foreach (['primary' => 'Principal', 'fallback' => 'Secours (Fallback)'] as $slot => $slotTitle)
                        @php $cfg = $summary['lanes'][$cap][$slot]; @endphp
                        <div class="slot">
                            <h3>{{ $slotTitle }}</h3>

                            <label>Fournisseur</label>
                            <select name="lanes[{{ $cap }}][{{ $slot }}][provider]">
                                @foreach ($summary['providers'] as $pCode => $p)
                                    @if (in_array($cap, $p['capabilities'], true))
                                        <option value="{{ $pCode }}" {{ $cfg['provider'] === $pCode ? 'selected' : '' }}>{{ $p['label'] }}</option>
                                    @endif
                                @endforeach
                            </select>

                            <label>Modèle</label>
                            <input type="text" list="models-{{ $cap }}" name="lanes[{{ $cap }}][{{ $slot }}][model]" value="{{ $cfg['model'] }}">
                            <div class="hint">Exemples : gpt-6.2-sol, claude-haiku-5-5, gemini-hydrogen</div>

                            <label>Effort de réflexion</label>
                            <select name="lanes[{{ $cap }}][{{ $slot }}][effort]">
                                @foreach ($summary['efforts'] as $effort)
                                    <option value="{{ $effort }}" {{ $cfg['effort'] === $effort ? 'selected' : '' }}>{{ $effort }}</option>
                                @endforeach
                            </select>

                            <label>
                                Clé API dédiée (optionnelle)
                                @if ($cfg['has_custom_key'])
                                    <span class="pill pill-ok">{{ $cfg['masked_custom_key'] }}</span>
                                @endif
                            </label>
                            <input type="password" name="lanes[{{ $cap }}][{{ $slot }}][custom_api_key]" placeholder="Laisser vide pour utiliser la clé du fournisseur" autocomplete="off">
                        </div>
                    @endforeach
                </div>

                <datalist id="models-{{ $cap }}">
                    @foreach ($summary['providers'] as $pCode => $p)
                        @foreach ($p['models'] as $m)
                            @if (in_array($cap, $m['capabilities'], true))
                                <option value="{{ $m['id'] }}">{{ $m['label'] }} ({{ $p['label'] }})</option>
                            @endif
                        @endforeach
                    @endforeach
                </datalist>
            </div>
        @endforeach

        <div class="actions">
            <button type="submit">Enregistrer les réglages</button>
        </div>
    </form>
</div>
</body>
</html>
