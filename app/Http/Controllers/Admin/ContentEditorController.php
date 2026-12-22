<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chef;
use App\Models\Dish;
use App\Models\Faq;
use App\Models\SampleMenu;
use App\Models\Service;
use App\Support\Audit;
use App\Support\ImageUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Draft / Approved editors for dishes, sample menus and FAQs. Only
 * approved items appear on the live site; drafts can be checked first
 * with Preview (?preview=1, admins only).
 */
class ContentEditorController extends Controller
{
    public const STATUSES = ['draft' => 'Draft', 'approved' => 'Approved'];

    /** @return array{model: class-string<Model>, label: string, plural: string, route: string, title: string, preview: string} */
    private function type(string $type): array
    {
        return match ($type) {
            'dishes' => ['model' => Dish::class, 'label' => 'dish', 'plural' => 'Dishes', 'route' => 'dishes', 'title' => 'name',
                'preview' => route('home', ['preview' => 1]) . '#dishes-title'],
            'menus' => ['model' => SampleMenu::class, 'label' => 'sample menu', 'plural' => 'Sample menus', 'route' => 'menus', 'title' => 'title',
                'preview' => route('menus.index', ['preview' => 1])],
            'faqs' => ['model' => Faq::class, 'label' => 'FAQ', 'plural' => 'FAQs', 'route' => 'faqs', 'title' => 'question',
                'preview' => route('home', ['preview' => 1]) . '#faq-title'],
            default => abort(404),
        };
    }

    private function fields(string $type, ?Model $item): array
    {
        $order = ['name' => 'display_order', 'label' => 'Order on the page', 'type' => 'number', 'hint' => 'Lower numbers come first.', 'min' => 0];

        return match ($type) {
            'dishes' => [
                ['name' => 'name', 'label' => 'Dish name', 'required' => true],
                ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => config('olami.regions'), 'placeholder' => 'No region'],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'hint' => 'One or two sentences.'],
                ['name' => 'image', 'label' => 'Photo', 'type' => 'file', 'hint' => $item?->image_path
                    ? 'A photo is uploaded. Choose a new one to replace it.' : 'JPG, PNG or WebP, at least 400 × 300. It is compressed and location data is removed.'],
                ['name' => 'image_alt', 'label' => 'Photo description (for screen readers)', 'hint' => 'What the photo shows, e.g. "Braised lamb on a white plate".'],
                $order,
            ],
            'menus' => [
                ['name' => 'title', 'label' => 'Menu title', 'required' => true],
                ['name' => 'service_id', 'label' => 'Experience', 'type' => 'select', 'placeholder' => 'Any experience',
                    'options' => Service::orderBy('display_order')->pluck('title', 'id')->all()],
                ['name' => 'chef_id', 'label' => 'Chef', 'type' => 'select', 'placeholder' => 'No chef named',
                    'options' => Chef::orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'courses_text', 'label' => 'Courses', 'type' => 'textarea', 'rows' => 8,
                    'hint' => 'One course per line: Course | Dish | Note. Course and note are optional, e.g. "Starter | Snoek pâté | with sourdough".'],
                ['name' => 'notes', 'label' => 'Note under the menu', 'type' => 'textarea'],
                $order,
            ],
            'faqs' => [
                ['name' => 'question', 'label' => 'Question', 'required' => true],
                ['name' => 'answer', 'label' => 'Answer', 'type' => 'textarea', 'rows' => 6, 'hint' => 'Needed before the FAQ can be approved.'],
                ['name' => 'topic', 'label' => 'Topic (optional, for your own sorting)'],
                $order,
            ],
        };
    }

    private function rules(string $type, ?Model $item): array
    {
        $status = ['required', Rule::in(array_keys(self::STATUSES))];
        $order = ['nullable', 'integer', 'min:0', 'max:9999'];

        return match ($type) {
            'dishes' => [
                'name' => ['required', 'string', 'max:120'],
                'region' => ['nullable', Rule::in(array_keys(config('olami.regions')))],
                'description' => ['nullable', 'string', 'max:600'],
                'image' => ['nullable', ...ImageUpload::RULES],
                'image_alt' => ['nullable', 'required_with:image', 'string', 'max:200'],
                'status' => $status, 'display_order' => $order,
            ],
            'menus' => [
                'title' => ['required', 'string', 'max:120'],
                'service_id' => ['nullable', 'integer', 'exists:services,id'],
                'chef_id' => ['nullable', 'integer', 'exists:chefs,id'],
                'courses_text' => ['nullable', 'string', 'max:4000', 'required_if:status,approved'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'status' => $status, 'display_order' => $order,
            ],
            'faqs' => [
                'question' => ['required', 'string', 'max:200'],
                'answer' => ['nullable', 'string', 'max:3000', 'required_if:status,approved'],
                'topic' => ['nullable', 'string', 'max:40'],
                'status' => $status, 'display_order' => $order,
            ],
        };
    }

    private const MESSAGES = [
        'courses_text.required_if' => 'Add at least one course before approving the menu.',
        'answer.required_if' => 'Write the answer before approving the FAQ.',
        'image_alt.required_with' => 'Describe the photo for people who can’t see it.',
        'image.dimensions' => 'Use a photo at least 400 pixels wide and 300 high.',
    ];

    public function index()
    {
        $type = $this->routeType();
        $t = $this->type($type);
        $items = $t['model']::query()->orderBy('display_order')->orderBy('id')->get();

        return view('admin.editor.index', compact('type', 't', 'items'));
    }

    public function create()
    {
        $type = $this->routeType();
        $t = $this->type($type);

        return view('admin.editor.form', ['type' => $type, 't' => $t, 'item' => null, 'fields' => $this->fields($type, null), 'values' => ['status' => 'draft']]);
    }

    /** The editor type comes from the route's defaults (dishes, menus or faqs). */
    private function routeType(): string
    {
        return (string) request()->route('type');
    }

    public function edit(string $id)
    {
        $type = $this->routeType();
        $t = $this->type($type);
        $item = $t['model']::findOrFail($id);
        $values = $item->toArray();
        if ($type === 'menus') {
            $values['courses_text'] = collect($item->courses ?? [])
                ->map(function ($c) {
                    [$course, $dish, $note] = [trim($c['course'] ?? ''), trim($c['dish'] ?? ''), trim($c['note'] ?? '')];
                    if ($course === '' && $note === '') {
                        return $dish;
                    }

                    return $course . ' | ' . $dish . ($note !== '' ? ' | ' . $note : '');
                })
                ->implode("\n");
        }

        return view('admin.editor.form', ['type' => $type, 't' => $t, 'item' => $item, 'fields' => $this->fields($type, $item), 'values' => $values]);
    }

    public function store(Request $request)
    {
        return $this->save($request, $this->routeType(), null);
    }

    public function update(Request $request, string $id)
    {
        $type = $this->routeType();
        $t = $this->type($type);

        return $this->save($request, $type, $t['model']::findOrFail($id));
    }

    private function save(Request $request, string $type, ?Model $item)
    {
        $t = $this->type($type);
        $data = $request->validate($this->rules($type, $item), self::MESSAGES);
        $data['display_order'] = (int) ($data['display_order'] ?? 0);

        if ($type === 'dishes') {
            if ($request->hasFile('image')) {
                try {
                    $url = ImageUpload::store($request->file('image'), 'dishes');
                } catch (\RuntimeException $e) {
                    return back()->withInput()->withErrors(['image' => $e->getMessage()]);
                }
                ImageUpload::delete($item?->image_path);
                $data['image_path'] = $url;
            }
            unset($data['image']);
        }

        if ($type === 'menus') {
            $data['courses'] = collect(preg_split('/\R/', (string) ($data['courses_text'] ?? '')))
                ->map(fn ($line) => array_map('trim', explode('|', $line)))
                ->filter(fn ($p) => implode('', $p) !== '')
                ->map(fn ($p) => count($p) === 1 ? ['course' => '', 'dish' => $p[0], 'note' => '']
                    : ['course' => $p[0], 'dish' => $p[1] ?? '', 'note' => $p[2] ?? ''])
                ->filter(fn ($c) => $c['dish'] !== '')
                ->values()->all();
            unset($data['courses_text']);
            if ($data['status'] === 'approved' && $data['courses'] === []) {
                return back()->withInput()->withErrors(['courses_text' => 'Add at least one dish before approving the menu.']);
            }
        }

        if (! $item && in_array($type, ['dishes', 'menus'], true)) {
            $base = Str::slug($data[$t['title']]) ?: Str::random(6);
            $slug = $base;
            for ($i = 2; $t['model']::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $data['slug'] = $slug;
        }

        $was = $item?->status;
        $item ? $item->update($data) : $item = $t['model']::create($data);

        Audit::record("{$type}." . ($was === null ? 'create' : 'update'), $item, sprintf('%s "%s"%s', ucfirst($t['label']), $item->{$t['title']},
            $was === null ? ' added as ' . self::STATUSES[$item->status] : ($was !== $item->status ? ': ' . self::STATUSES[$was] . ' to ' . self::STATUSES[$item->status] : ' edited')));

        return redirect()->route("admin.{$t['route']}.edit", $item->id)->with('success', ucfirst($t['label']) . ' saved as ' . strtolower(self::STATUSES[$item->status]) . '.');
    }

    public function destroy(Request $request, string $id)
    {
        $type = $this->routeType();
        $t = $this->type($type);
        $item = $t['model']::findOrFail($id);
        $request->validate(['understood' => ['accepted']], ['understood.accepted' => 'Tick the box to confirm.']);

        if ($type === 'dishes') {
            ImageUpload::delete($item->image_path);
        }
        $title = $item->{$t['title']};
        $item->delete();
        Audit::record("{$type}.delete", null, ucfirst($t['label']) . " \"{$title}\" deleted.");

        return redirect()->route("admin.{$t['route']}.index")->with('success', ucfirst($t['label']) . ' deleted.');
    }
}
