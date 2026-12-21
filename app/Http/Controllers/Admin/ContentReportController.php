<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ContentReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        abort_unless($user->can('reports.view'), 403);
        $types = [];
        if ($user->can('cms.manage')) {
            $types = ['pages', 'posts', 'media_items'];
        }
        if ($user->canAny(['resources.manage', 'resources.approve_safety'])) {
            array_push($types, 'technical_resources', 'resource_reviews', 'resource_downloads');
        }
        abort_if(! $types, 403);
        $request->validate(['type' => 'nullable|in:'.implode(',', $types), 'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d', 'q' => 'nullable|string|max:150', 'author'=>'nullable|string|max:100','status' => 'nullable|string|max:50']);
        $type = $request->input('type') ?: $types[0];
        $query = DB::table($type.' as t');
        $title = 't.title';
        $date = 't.created_at';
        $state = 't.status';
        if (in_array($type, ['resource_downloads', 'resource_reviews'])) {
            $query->join('technical_resources as r', 'r.id', '=', 't.resource_id');
            $title = 'r.title';
            $state = $type === 'resource_reviews' ? 't.decision' : 'r.access_level';
        } elseif ($type === 'technical_resources') {
            $state = 't.review_status';
        } elseif ($type === 'media_items') {
            $state = "CASE WHEN t.archived_at IS NOT NULL THEN 'archived' WHEN t.is_published THEN 'published' ELSE 'draft' END";
        }
        $owner=match($type) {
            'pages'=>'created_by','posts'=>'author_id','media_items'=>'uploaded_by','technical_resources'=>'created_by',
            'resource_reviews'=>'user_id',default=>null,
        };
        if ($owner && $request->filled('author')) {
            $query->whereIn('t.'.$owner,DB::table('users')->select('id')->where('name','like','%'.$request->input('author').'%'));
        }
        $query->selectRaw("$title as title, $state as state, $date as recorded")
            ->when($request->filled('q'), fn ($q) => $q->where($title, 'like', '%'.$request->input('q').'%'))
            ->when($request->filled('status'), fn ($q) => $q->whereRaw("$state = ?", [$request->input('status')]))
            ->when($request->filled('from'), fn ($q) => $q->where($date, '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->where($date, '<', Carbon::parse($request->input('to'))->addDay()))
            ->orderByDesc('t.id');
        if ($request->boolean('csv')) {
            return response()->streamDownload(function () use ($query) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Title', 'State or access', 'Created UTC'], ',', '"', '');
                foreach ($query->cursor() as $row) {
                    $cells = array_map(fn ($v) => preg_match('/^\s*[=+@-]/', (string) $v) ? "'".$v : $v, (array) $row);
                    fputcsv($out, $cells, ',', '"', '');
                }
                fclose($out);
            }, $type.'.csv', ['Content-Type' => 'text/csv']);
        }
        $counts=(clone $query)->reorder()->select([])->selectRaw("$state as bucket, COUNT(*) as total")->groupByRaw($state)->get();
        $monthly=(clone $query)->reorder()->select([])->selectRaw("YEAR($date) as yr, MONTH($date) as mo, COUNT(*) as total")
            ->groupByRaw("YEAR($date), MONTH($date)")->orderByDesc('yr')->orderByDesc('mo')->limit(12)->get();
        $distribution=[];
        if ($type==='technical_resources') {
            $distribution=(clone $query)->reorder()->select([])->leftJoin('resource_categories as cat','cat.id','=','t.resource_category_id')
                ->selectRaw('cat.name as category,t.access_level,COUNT(*) as total')->groupBy('cat.name','t.access_level')->get();
        }
        $rows = $query->paginate(25)->withQueryString();

        return view('admin.operations.content-report',compact('rows','types','type','counts','monthly','distribution'));
    }
}
