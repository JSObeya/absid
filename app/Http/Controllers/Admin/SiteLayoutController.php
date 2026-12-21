<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicSite\PublicSiteController;
use App\Models\MediaItem;
use App\Models\SystemSetting;
use App\Services\Security\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SiteLayoutController extends Controller
{
    public const SECTIONS = ['Hero', 'Vision and mission', 'Objectives', 'Membership fees', 'Application process', 'Events, news and resources', 'Featured members', 'Partners', 'FAQs',
        'Introduction','Upcoming events','Latest news','Technical resources','Gallery','Safety notices','Join ABSID','Contact'];

    public const LINKS = ['home', 'about', 'membership.info', 'directory.index', 'training.index', 'resources.index', 'news.index', 'partners.index', 'contact.show', 'verify.index', 'register'];

    public static function layout(bool $draft = false): array
    {
        $base = ['sections' => range(0,8), 'menus' => [], 'headline' => null, 'hero' => [], 'banners'=>[]];
        $live = SystemSetting::getValue('site_layout_live', []) + $base;

        if (! $draft) {
            $now = now('Africa/Lagos')->format('Y-m-d\TH:i');
            foreach ($live['banners'] as $banner) {
                if (($banner['start'] ?? '') <= $now && (empty($banner['end']) || $banner['end'] > $now)) {
                    $live['hero']=$banner;
                    $live['headline']=$banner['headline'];
                    break;
                }
            }
            $hero = $live['hero'];
            if ((! empty($hero['start']) && $hero['start'] > $now) || (! empty($hero['end']) && $hero['end'] <= $now)) {
                $live['hero'] = [];
                $live['headline'] = null;
            }
        }

        return $draft ? SystemSetting::getValue('site_layout_draft', []) + $live : $live;
    }

    public static function visibleMenu(array $layout)
    {
        $links=collect($layout['menus'])->where('enabled',1)->filter(fn ($link) => match ($link['visibility'] ?? 'all') {
            'guest'=>auth()->guest(), 'signed'=>auth()->check(), default=>true,
        });
        $ids=$links->pluck('target')->filter(fn ($target)=>str_starts_with($target,'page:'))->map(fn ($target)=>(int)substr($target,5));
        $pages=$ids->isEmpty()?collect():\App\Models\Page::whereKey($ids->all())->get()->filter->isPublished()->keyBy('id');
        return $links->map(function ($link) use ($pages) {
            if (str_starts_with($link['target'],'page:')) {
                $page=$pages->get((int)substr($link['target'],5));
                if (!$page) return null;
                $link['href']=route('page.show',$page->slug);
            }
            return $link;
        })->filter();
    }

    public function edit()
    {
        return view('admin.operations.layout', ['layout' => self::layout(true), 'images' => MediaItem::where('is_published', true)->whereNull('archived_at')->where('mime', 'like', 'image/%')->pluck('title', 'id')]);
    }

    public function preview(PublicSiteController $site)
    {
        return response($site->home()->with('siteLayout', self::layout(true))->render())
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex');
    }

    public function save(Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'mode' => 'required|in:draft,live',
            'headline' => 'nullable|string|max:160',
            'hero' => 'array:start,end,support,image,alt,primary,secondary,primary_route,secondary_route',
            'hero.start' => 'nullable|date_format:Y-m-d\TH:i',
            'hero.end' => 'nullable|date_format:Y-m-d\TH:i',
            'hero.support' => 'nullable|string|max:500',
            'hero.image' => 'nullable|integer',
            'hero.alt' => 'required_with:hero.image|nullable|string|max:255',
            'hero.primary' => 'nullable|string|max:40',
            'hero.secondary' => 'nullable|string|max:40',
            'hero.primary_route' => 'nullable|in:'.implode(',', self::LINKS),
            'hero.secondary_route' => 'nullable|in:'.implode(',', self::LINKS),
            'banners'=>'array|max:3',
            'banners.*'=>'array:headline,start,end,support,image,alt,primary,secondary,primary_route,secondary_route',
            'banners.*.headline'=>'nullable|string|max:160',
            'banners.*.start'=>'nullable|date_format:Y-m-d\TH:i',
            'banners.*.end'=>'nullable|date_format:Y-m-d\TH:i',
            'banners.*.support'=>'nullable|string|max:500',
            'banners.*.image'=>'nullable|integer',
            'banners.*.alt'=>'nullable|string|max:255',
            'banners.*.primary'=>'nullable|string|max:40',
            'banners.*.secondary'=>'nullable|string|max:40',
            'banners.*.primary_route'=>'nullable|in:'.implode(',', self::LINKS),
            'banners.*.secondary_route'=>'nullable|in:'.implode(',', self::LINKS),
            'order' => 'required|array:'.implode(',',array_keys(self::SECTIONS)),
            'order.*' => 'integer|min:0|max:99',
            'visible' => 'required|array|min:1',
            'visible.*' => 'integer|between:0,16|distinct',
            'links' => 'nullable|array|max:24',
            'links.*.label' => 'nullable|string|max:45',
            'links.*.location' => 'required|in:header,footer,mobile,quick,member',
            'links.*.visibility'=>'nullable|in:all,signed,guest',
            'links.*.target' => 'nullable|string|max:500',
            'links.*.parent' => 'nullable|integer|min:1|max:24',
            'links.*.order' => 'required|integer|between:0,99',
            'links.*.enabled' => 'nullable|boolean',
            'links.*.blank' => 'nullable|boolean',
        ]);
        $live = $data['mode'] === 'live';
        abort_if($live && ! $request->user()->can('cms.publish'), 403);
        $order = array_intersect_key($data['order'], array_flip($data['visible']));
        asort($order, SORT_NUMERIC);
        $menus = [];
        foreach ($data['links'] ?? [] as $index => $row) {
            if (empty($row['label']) && empty($row['target'])) {
                continue;
            }
            $target = $row['target'] ?? '';
            $external = str_starts_with($target, 'https://') && filter_var($target, FILTER_VALIDATE_URL)
                && ! parse_url($target, PHP_URL_USER) && ! str_contains($target, '\\');
            $internal=preg_match('/^page:([1-9]\d{0,17})$/D',$target,$matches) && \App\Models\Page::find($matches[1])?->isPublished();
            if (! is_numeric($index) || empty($row['label']) || (! in_array($target, self::LINKS, true) && ! $external && ! $internal)) {
                throw ValidationException::withMessages(['links' => 'Enter a label and an approved route or HTTPS URL.']);
            }
            if ($parent = $row['parent'] ?? null) {
                $root = $data['links'][$parent] ?? null;
                if (! $root || empty($root['label']) || ! empty($root['parent']) || $root['location'] !== $row['location']) {
                    throw ValidationException::withMessages(['links' => 'Select a top-level parent in the same menu.']);
                }
            }
            $menus[$index] = $row;
        }
        uasort($menus, fn ($a, $b) => $a['order'] <=> $b['order']);
        $hero = $data['hero'] ?? [];
        if (! empty($hero['start']) && ! empty($hero['end']) && $hero['end'] <= $hero['start']) {
            throw ValidationException::withMessages(['hero.end' => 'The end must be after the start.']);
        }
        if (! empty($hero['image'])) {
            MediaItem::where('is_published', true)->whereNull('archived_at')
                ->where('mime', 'like', 'image/%')->findOrFail($hero['image']);
        }
        if (! $order) {
            throw ValidationException::withMessages(['order' => 'Choose a position for each visible section.']);
        }
        $banners=[];
        foreach ($data['banners'] ?? [] as $banner) {
            if (empty($banner['headline'])) continue;
            if (!empty($banner['end']) && $banner['end']<=($banner['start']??'')) {
                throw ValidationException::withMessages(['banners'=>'Check the banner date range.']);
            }
            if (!empty($banner['image'])) {
                if (empty($banner['alt'])) throw ValidationException::withMessages(['banners'=>'Describe the banner image.']);
                MediaItem::where('is_published',true)->whereNull('archived_at')->where('mime','like','image/%')->findOrFail($banner['image']);
            }
            $banners[]=$banner;
        }
        if (isset($order[5]) && array_intersect([10,11,12],array_keys($order))) {
            throw ValidationException::withMessages(['visible'=>'Disable the combined section before choosing separate feeds.']);
        }
        $layout = ['banners'=>$banners,'hero' => $hero, 'sections' => array_keys($order), 'menus' => $menus, 'headline' => $data['headline'] ?? null];
        $setting = SystemSetting::setValue('site_layout_'.$data['mode'], $layout, 'cms', 'json', false, $request->user()->id);
        if ($live) {
            SystemSetting::setValue('site_layout_draft', $layout, 'cms', 'json', false, $request->user()->id);
        }
        $audit->log('cms.layout_'.$data['mode'], $setting);

        return back()->with('success', $live ? 'Website layout published.' : 'Draft saved.');
    }
}
