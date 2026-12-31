<?php

use App\Network\ConnectionAnswer;

it('is old once it has stood for as long as it may', function (int $now, bool $old) {
    expect((new ConnectionAnswer(online: true, at: 1000))->isOld($now, 30))->toBe($old);
})->with([
    'just found out' => [1000, false],
    'a second short' => [1029, false],
    'as long as it may' => [1030, true],
    'long past' => [5000, true],
]);
