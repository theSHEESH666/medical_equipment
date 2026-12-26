<?php
// Small line icons, drawn with SVG. Use: icon('wrench')

function icon($name)
{
    $shapes = [
        'board'    => '<path d="M4 5h7v6H4zM13 5h7v6h-7zM4 13h7v6H4zM13 13h7v6h-7z"/>',
        'machine'  => '<path d="M3 5h18v11H3zM9 20h6M12 16v4M6 11h3l2-3 2 5 1.5-2H18"/>',
        'building' => '<path d="M5 21V4h14v17M3 21h18M12 7v6M9 10h6M10 21v-4h4v4"/>',
        'alert'    => '<path d="M12 4 2.8 20h18.4zM12 10v5M12 17.5v.1"/>',
        'wrench'   => '<path d="M14.5 6.5a4.5 4.5 0 0 1 5.6-1.2l-3 3 .6 2 2 .6 1.3-1.3a4.5 4.5 0 0 1-6.3 4.9L8 21l-4-4 6.7-6.7a4.5 4.5 0 0 1 3.8-3.8z"/>',
        'calendar' => '<path d="M4 6h16v14H4zM4 10.5h16M8 3.5V8M16 3.5V8M9 15l2.2 2.2L15.5 13"/>',
        'login'    => '<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . $shapes[$name] . '</svg>';
}
