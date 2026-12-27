<?php

declare(strict_types=1);

use App\Support\RichText;

it('keeps only bold, italic, links, and line breaks', function (string $input, string $expected): void {
    expect(RichText::sanitize($input))->toBe($expected);
})->with([
    'teks biasa' => ['Halo Barabai', 'Halo Barabai'],
    'tebal & miring' => ['<b>a</b> <i>b</i> <strong>c</strong> <em>d</em>', '<strong>a</strong> <em>b</em> <strong>c</strong> <em>d</em>'],
    'atribut dibuang' => ['<p style="color:red" onclick="x()" class="a">teks</p>', '<p>teks</p>'],
    'script & style' => ['<script>alert(1)</script><style>*{}</style>aman', 'aman'],
    'tag asing jadi teks' => ['<h1>Judul</h1><img src=x onerror=alert(1)>', 'Judul'],
    'tautan javascript' => ['<a href="javascript:alert(1)">klik</a>', 'klik'],
    'tautan data:' => ['<a href="data:text/html,x">klik</a>', 'klik'],
    'tautan internal' => ['<a href="/shop" target="_top">toko</a>', '<a href="/shop">toko</a>'],
    'tautan luar' => ['<a href="https://instagram.com/neoskara">IG</a>', '<a href="https://instagram.com/neoskara" target="_blank" rel="noopener nofollow">IG</a>'],
    'div dari contenteditable' => ['<div>satu</div><div><br></div>', '<p>satu</p>'],
    'entitas' => ['a &lt;b&gt; & "c"', 'a &lt;b&gt; &amp; &quot;c&quot;'],
    'iframe' => ['<iframe src="https://evil.test"></iframe>ok', 'ok'],
]);
