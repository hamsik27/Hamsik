<?php
/**
 * includes/bio_icons.php — أيقونات شبكات التواصل 3D
 */

function getBioIcon($type, $size = 28) {
    $icons = [

'instagram' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none">
  <defs>
    <radialGradient id="ig_g" cx="30%" cy="107%" r="150%">
      <stop offset="0%" stop-color="#ffd600"/>
      <stop offset="28%" stop-color="#ff7a00"/>
      <stop offset="52%" stop-color="#ff0069"/>
      <stop offset="74%" stop-color="#d300c5"/>
      <stop offset="100%" stop-color="#7638fa"/>
    </radialGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#ig_g)"/>
  <rect x="6.5" y="6.5" width="11" height="11" rx="3.5" stroke="white" stroke-width="1.5" fill="none"/>
  <circle cx="12" cy="12" r="2.8" stroke="white" stroke-width="1.5" fill="none"/>
  <circle cx="17" cy="7" r="0.8" fill="white"/>
</svg>',

'facebook' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="fb_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#18acfe"/>
      <stop offset="100%" stop-color="#0163e0"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#fb_g)"/>
  <path d="M13.3 20v-7.3h2.4l.4-2.8h-2.8v-1.8c0-.8.2-1.3 1.3-1.3h1.4V4.1c-.2 0-1.1-.1-2.1-.1-2.1 0-3.5 1.3-3.5 3.6v2H8v2.8h2.4V20z" fill="white"/>
</svg>',

'twitter' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="tw_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#1d1d1d"/>
      <stop offset="100%" stop-color="#2f3136"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#tw_g)"/>
  <path d="M17.5 6h-2l-3.5 4.5L8.5 6H4l5.5 7L4 19h2l4-5 4 5h4.5l-5.8-7.5z" fill="white"/>
</svg>',

'tiktok' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="tt_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#010101"/>
      <stop offset="100%" stop-color="#1a1a1a"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#tt_g)"/>
  <path d="M17 8.5c-1.2-.8-1.9-2.2-2-3.5h-2.3v10.5c0 1.1-.9 2-2 2s-2-.9-2-2 .9-2 2-2c.2 0 .4 0 .6.1V11.2c-.2 0-.4 0-.6 0-2.4 0-4.3 1.9-4.3 4.3s1.9 4.3 4.3 4.3 4.3-1.9 4.3-4.3V10c.9.6 2 .9 3 .9V8.5z" fill="white"/>
  <path d="M17.5 9.2c1 0 1.9.3 2.5.8V7.8c-.7-.3-1.6-.5-2.5-.5v1.9z" fill="#ff0050" opacity="0.8"/>
  <path d="M10.7 13.5c-.2 0-.4-.1-.6-.1v2.3c.2 0 .4.1.6.1 1.1 0 2-.9 2-2v-.3c-.5.6-1.2 1-2 1z" fill="#00f2ea" opacity="0.8"/>
</svg>',

'snapchat' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="sc_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#fffc00"/>
      <stop offset="100%" stop-color="#ffd700"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#sc_g)"/>
  <path d="M12 4.5c-2.5 0-4 1.8-4 4v.8c-.6.1-1 .4-1 .8 0 .5.5.8 1.1.9-.4.8-1 1.4-1.6 1.6-.2.1-.3.2-.3.4 0 .3.3.5.6.6.5.1 1.1.2 1.4.5.1.1.1.2-.1.5-.1.1-.2.3-.2.5 0 .4.4.7.9.7.3 0 .6-.1.9-.3.4-.2.9-.4 1.3-.4.4 0 .9.2 1.3.4.3.2.6.3.9.3.5 0 .9-.3.9-.7 0-.2-.1-.4-.2-.5-.2-.3-.2-.4-.1-.5.3-.3.9-.4 1.4-.5.3-.1.6-.3.6-.6 0-.2-.1-.3-.3-.4-.6-.2-1.2-.8-1.6-1.6.6-.1 1.1-.4 1.1-.9 0-.4-.4-.7-1-.8V8.5c0-2.2-1.5-4-4-4z" fill="white"/>
</svg>',

'youtube' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="yt_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#ff3d3d"/>
      <stop offset="100%" stop-color="#c4302b"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#yt_g)"/>
  <path d="M19.8 8.2s-.2-1.4-.8-1.9c-.8-.8-1.7-.8-2.1-.9C14.8 5.3 12 5.3 12 5.3s-2.8 0-4.9.1c-.4.1-1.3.1-2.1.9-.6.5-.8 1.9-.8 1.9S4 9.7 4 11.3v1.4c0 1.6.2 3.1.2 3.1s.2 1.4.8 1.9c.8.8 1.8.7 2.3.8 1.7.2 7.7.2 7.7.2s2.8 0 4.9-.1c.4-.1 1.3-.1 2.1-.9.6-.5.8-1.9.8-1.9s.2-1.6.2-3.1v-1.4c0-1.6-.2-3.1-.2-3.1zm-11.8 6v-5.4l5.7 2.7-5.7 2.7z" fill="white"/>
</svg>',

'linkedin' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="li_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#0a66c2"/>
      <stop offset="100%" stop-color="#004182"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#li_g)"/>
  <path d="M6.5 8.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM5.5 10h2v8.5h-2V10zm4.5 0h1.9v1.2c.7-1 1.7-1.4 2.8-1.4 2 0 3.3 1.4 3.3 3.5V18.5h-2v-4.8c0-1.2-.6-1.9-1.7-1.9s-2.1.8-2.1 2.1v4.6H10V10z" fill="white"/>
</svg>',

'whatsapp' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="wa_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#25d366"/>
      <stop offset="100%" stop-color="#128c7e"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#wa_g)"/>
  <path d="M12 4C7.6 4 4 7.6 4 12c0 1.5.4 2.9 1.1 4.1L4 20l4.1-1.1C9.3 19.6 10.6 20 12 20c4.4 0 8-3.6 8-8s-3.6-8-8-8zm4.1 11.1c-.2.5-1 1-1.5 1-.5.1-1 .1-1.5-.1-.4-.1-.9-.3-1.4-.6-2.5-1.1-4.1-3.6-4.2-3.8-.1-.2-.9-1.2-.9-2.3 0-1.1.6-1.6.8-1.9.2-.2.4-.3.6-.3h.4c.2 0 .4 0 .5.4.2.5.7 1.7.8 1.8.1.2.1.3 0 .5-.1.2-.1.3-.3.5-.1.2-.3.4-.4.5-.1.2-.3.4-.1.7.2.3.9 1.5 2 2 1.4.7 2.5.5 2.8.3.3-.2.5-.5.6-.8.1-.3.5-.4.8-.3l1.5.7c.3.1.5.2.5.4 0 .5-.2 1.2-.5 1.7z" fill="white"/>
</svg>',

'phone' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="ph_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#4ade80"/>
      <stop offset="100%" stop-color="#16a34a"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#ph_g)"/>
  <path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1L6.6 10.8z" fill="white"/>
</svg>',

'email' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="em_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#ea4335"/>
      <stop offset="100%" stop-color="#bb001b"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#em_g)"/>
  <path d="M20 8l-8 5-8-5V6l8 5 8-5v2zm0 10H4V10l8 5 8-5v8z" fill="white"/>
</svg>',

'maps' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="mp_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#4285f4"/>
      <stop offset="50%" stop-color="#34a853"/>
      <stop offset="100%" stop-color="#ea4335"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#mp_g)"/>
  <path d="M12 2C8.1 2 5 5.1 5 9c0 5.2 7 13 7 13s7-7.8 7-13c0-3.9-3.1-7-7-7zm0 9.5c-1.4 0-2.5-1.1-2.5-2.5S10.6 6.5 12 6.5s2.5 1.1 2.5 2.5-1.1 2.5-2.5 2.5z" fill="white"/>
</svg>',

'website' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="wb_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#6366f1"/>
      <stop offset="100%" stop-color="#4338ca"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#wb_g)"/>
  <circle cx="12" cy="12" r="8" stroke="white" stroke-width="1.5" fill="none"/>
  <path d="M12 4c-2 2-3 5-3 8s1 6 3 8m0-16c2 2 3 5 3 8s-1 6-3 8M4 12h16" stroke="white" stroke-width="1.5" fill="none" stroke-linecap="round"/>
</svg>',

'custom' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="cu_g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#f59e0b"/>
      <stop offset="100%" stop-color="#d97706"/>
    </linearGradient>
  </defs>
  <rect width="24" height="24" rx="6" fill="url(#cu_g)"/>
  <path d="M13 3h-2v8H3v2h8v8h2v-8h8v-2h-8z" fill="white"/>
</svg>',

    ];

    return $icons[$type] ?? $icons['custom'];
}

// Brand colors for type selector backgrounds
function getBtnTypeBg($type) {
    $colors = [
        'instagram' => 'linear-gradient(135deg,#f9ce34,#ee2a7b,#6228d7)',
        'facebook'  => 'linear-gradient(135deg,#18acfe,#0163e0)',
        'twitter'   => 'linear-gradient(135deg,#1d1d1d,#444)',
        'tiktok'    => 'linear-gradient(135deg,#010101,#333)',
        'snapchat'  => 'linear-gradient(135deg,#fffc00,#ffd700)',
        'youtube'   => 'linear-gradient(135deg,#ff3d3d,#c4302b)',
        'linkedin'  => 'linear-gradient(135deg,#0a66c2,#004182)',
        'whatsapp'  => 'linear-gradient(135deg,#25d366,#128c7e)',
        'phone'     => 'linear-gradient(135deg,#4ade80,#16a34a)',
        'email'     => 'linear-gradient(135deg,#ea4335,#bb001b)',
        'maps'      => 'linear-gradient(135deg,#4285f4,#34a853)',
        'website'   => 'linear-gradient(135deg,#6366f1,#4338ca)',
        'custom'    => 'linear-gradient(135deg,#f59e0b,#d97706)',
    ];
    return $colors[$type] ?? $colors['custom'];
}
