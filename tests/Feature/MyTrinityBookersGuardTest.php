<?php

// tests/Feature/MyTrinityBookersGuardTest.php
//
// Reading a MyTrinity Enrolment ID out of pasted text happens in
// App\Services\MyTrinityBookers and nowhere else. Keyed on the act: the
// pattern that finds one. Comments are stripped by guardSources().

test('MyTrinity Enrolment IDs are read once, in MyTrinityBookers', function () {
    expect(guardOffenders('~TCL/F2F/\\\\d~', ['app/Services/MyTrinityBookers.php']))->toBe([]);
});
