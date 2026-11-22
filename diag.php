<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\VoterEligibility;
use Illuminate\Support\Facades\DB;

$polls = App\Models\Poll::orderBy('id')->get();
echo "--- verified voters: canVoteIn by poll (ignoring dates) ---\n";
foreach (DB::table('users')->where('role', 'voter')->where('action', 'verified')->orderBy('id')->limit(6)->get(['id','school_id','type','hall','Programs']) as $u) {
    $model = App\Models\User::find($u->id);
    $flags = [];
    foreach ($polls as $p) {
        $flags[$p->id] = VoterEligibility::canVoteIn($model, $p) ? 'YES' : 'no';
    }
    echo json_encode([
        'id' => $u->id, 'school_id' => $u->school_id, 'type' => $u->type,
        'hall' => $u->hall, 'programs' => $u->Programs ?? null, 'can_vote' => $flags,
    ])."\n";
}

echo "\n--- all verified staff ---\n";
foreach (DB::table('users')->where('role','voter')->where('type','staff')->where('action','verified')->orderBy('id')->get(['id','school_id','Programs']) as $u) {
    $model = App\Models\User::find($u->id);
    echo json_encode(['id'=>$u->id, 'school_id'=>$u->school_id, 'programs'=>$u->Programs ?? null,
        'staff_poll' => VoterEligibility::canVoteIn($model, App\Models\Poll::find(7)) ? 'YES':'no'])."\n";
}
