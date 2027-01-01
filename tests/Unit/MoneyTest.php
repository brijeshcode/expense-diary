<?php

use App\Support\Money;

it('parses amounts to paise without floats', function (string $input, int $paise) {
    expect(Money::parse($input))->toBe($paise);
})->with([
    ['0', 0], ['1', 100], ['123.45', 12345], ['123.4', 12340], ['0.05', 5], ['.5', 50],
    ['1,234.50', 123450], [' 10 ', 1000], ['1,00,000', 10000000],
    ['19.99', 1999], ['0.29', 29], ['1.1', 110], ['999999999999.99', 99999999999999],
]);

it('rejects invalid amounts', function (string $input) {
    expect(Money::tryParse($input))->toBeNull();
})->with(['', ' ', '.', '-5', '+5', '1.234', '1.', 'abc', '1e3', '12.3.4', '1 000.5x', '1234567890123', '१२३']);

it('throws on invalid input in parse', function () {
    Money::parse('abc');
})->throws(InvalidArgumentException::class);

it('formats paise with Indian grouping', function (int $paise, string $text) {
    expect(Money::format($paise))->toBe($text);
})->with([
    [0, '₹0.00'], [5, '₹0.05'], [12345, '₹123.45'], [100000, '₹1,000.00'],
    [12345678, '₹1,23,456.78'], [-250050, '-₹2,500.50'], [1000000000, '₹1,00,00,000.00'],
]);

it('round-trips through the input format', function () {
    expect(Money::toInput(12345))->toBe('123.45')->and(Money::parse(Money::toInput(7)))->toBe(7);
    expect(Money::toInput(-12345))->toBe('-123.45')->and(Money::toInput(-5))->toBe('-0.05');
});

it('formats whole rupees and integer percentages', function () {
    expect(Money::whole(12345678))->toBe('₹1,23,456')
        ->and(Money::percent(1, 3))->toBe('33.33')
        ->and(Money::percent(1, 8))->toBe('12.50')
        ->and(Money::percent(5, 0))->toBe('0.00')
        ->and(Money::basisPoints(250, 1000))->toBe(2500);
});
