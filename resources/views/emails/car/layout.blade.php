<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'CAR Notification')</title>
    <style>
        /*
         * ── Color Palette ────────────────────────────────────
         *  Green  #3aaa35   (leaves)
         *  Gold   #f5c800   (lightning bolt)
         *  Red    #cc1f1f   (EC lettering)
         *  Black  #0d0d0d   (background)
         * ──────────────────────────────────────────────────────── */

        body        { margin: 0; padding: 0; background: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; color: #1e1e1e; }
        .wrapper    { max-width: 620px; margin: 32px auto; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,.12); }

        /* ── Header ── */
        .header         { background: #3aaa35; padding: 0; }
        .header-top     { padding: 22px 32px 14px; border-bottom: 3px solid #f5c800; }
        .header-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: #ffffff; margin: 0 0 6px; }
        .header-title   { margin: 0; color: #ffffff; font-size: 18px; font-weight: 700; line-height: 1.3; }
        .header-sub     { padding: 10px 32px 14px; }
        .header-sub-inner { display: inline-flex; align-items: center; gap: 8px; }
        .header-sub-dot  { width: 7px; height: 7px; border-radius: 50%; background: #f5c800; flex-shrink: 0; position: relative; top: 6px;}
        .header-sub-text { font-size: 12px; color: #d4f0d3; letter-spacing: 0.02em; margin-left: 5px;}

        /* ── Status pills ── */
        .status-pill      { display: inline-block; padding: 2px 10px; border-radius: 99px; font-size: 12px; font-weight: 700; letter-spacing: 0.03em; }
        .pill-open        { background: #e8e8e6; color: #5f5e5a; }
        .pill-inprogress  { background: #daeaf9; color: #185fa5; }
        .pill-escalated   { background: #fde8e8; color: #a32d2d; }
        .pill-closed      { background: #e5efd8; color: #3b6d11; }
        .pill-cancel      { background: #efefed; color: #888780; }

        /* ── Body ── */
        .body           { padding: 28px 32px; }
        .body p         { margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #374151; }
        .body p strong  { color: #0d0d0d; }

        /* ── Detail box — gold left accent ── */
        .detail-box         { background: #fefdf0; border: 1px solid #e8d96a; border-left: 4px solid #f5c800; border-radius: 8px; padding: 16px 20px; margin: 18px 0; }
        .detail-table       { width: 100%; border-collapse: collapse; }
        .detail-table tr    { border-bottom: 1px solid #e8d96a; }
        .detail-table tr:last-child { border-bottom: none; }
        .detail-label       { color: #6b7280; font-weight: 700; font-size: 11px; letter-spacing: 0.05em; text-transform: uppercase; padding: 8px 12px 8px 0; vertical-align: middle; white-space: nowrap; width: 1%; }
        .detail-value       { color: #111827; font-weight: 500; font-size: 14px; padding: 8px 0; text-align: right; vertical-align: middle; }

        /* ── CTA — green bg, gold border + text ── */
        .cta    { text-align: center; margin: 24px 0 8px; }
        .cta a  { display: inline-block; background: #3aaa35; color: #ffffff; text-decoration: none;
                  padding: 13px 34px; border-radius: 6px; font-size: 14px; font-weight: 700;
                  letter-spacing: 0.04em; border: 2px solid #f5c800; }

        /* ── Footer — green bg, gold top stripe ── */
        .footer      { background: #3aaa35; border-top: 3px solid #f5c800; padding: 10px 32px 16px 32px; text-align: center; font-size: 12px; color: #d4f0d3; }
        .footer span { color: #f5c800; font-weight: 700; }
    </style>
</head>
<body>
<div style="display:none;font-size:1px;line-height:1px;max-height:0px;max-width:0px;opacity:0;overflow:hidden;mso-hide:all;">CAR Automation Notification &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj; &#847; &zwnj;</div>
<div class="wrapper">

    <div class="header">
        <div class="header-top">
            <p class="header-eyebrow">Corrective Action Request Automation</p>
            <h1 class="header-title">@yield('header-title', 'CAR Notification')</h1>
        </div>
        <div class="header-sub">
            <span class="header-sub-inner">
                <span class="header-sub-dot"></span>
                <span class="header-sub-text">{{ config('car-email.company_name') }}</span>
            </span>
        </div>
    </div>

    <div class="body">
        @yield('content')

        <div class="cta">
            @section('cta')
                <a href="{{ route('car-requests.show', $car->id) }}">Open CAR Automation</a>
            @show
        </div>
    </div>

    <div class="footer">
        This is an automated notification from <span>CAR Automation</span>. Please do not reply to this email.
    </div>

</div>
</body>
</html>