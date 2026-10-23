<?php

declare(strict_types=1);

it('formats an integer amount as Rupiah', function (): void {
    $this->blade('<x-price :amount="1250000" />')
        ->assertSee('Rp1.250.000')
        ->assertDontSee('Rp1,250,000');
});

it('shows the compare-at price only when it is higher', function (): void {
    $this->blade('<x-price :amount="329000" :compare-at="399000" />')
        ->assertSeeInOrder(['Rp329.000', 'Rp399.000']);

    $this->blade('<x-price :amount="329000" :compare-at="329000" />')
        ->assertSee('Rp329.000')
        ->assertDontSee('<s class', false);
});
