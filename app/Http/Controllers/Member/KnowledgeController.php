<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\TechnicalResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KnowledgeController extends Controller
{
    public function bookmark(Request $request, TechnicalResource $resource)
    {
        abort_unless(TechnicalResource::released()->whereKey($resource->id)->exists(), 404);
        $key = ['user_id' => $request->user()->id, 'resource_id' => $resource->id];
        if ($request->boolean('remove')) {
            DB::table('resource_bookmarks')->where($key)->delete();
        } else {
            DB::table('resource_bookmarks')->insertOrIgnore($key + ['created_at' => now()]);
        }

        return back()->with('success', 'Saved resources updated.');
    }
}
