<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Popup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PopupController extends Controller
{
    public function index()
    {
        $popups = DB::table('popups')->get();
        return view('admin.popup.index', compact('popups'));
    }

    public function list()
    {
        $popups = DB::table('popups')->get()->map(function ($popup) {
            $model = new Popup((array) $popup);
            $row = (array) $popup;
            $row['link_type'] = $model->effectiveLinkType();
            $row['resolved_link'] = $model->resolvedLink();
            $row['button_label'] = $model->buttonLabel();
            return $row;
        });

        return response()->json($popups);
    }

    public function add(Request $request)
    {
        if ($request->getMethod() == 'GET') {
            return view('admin.popup.add');
        }

        $data = $this->validatePopup($request);

        $popup = new Popup();
        if ($request->hasFile('desktop_image')) {
            $popup->desktop_image = $request->file('desktop_image')->store('uploads/popup');
        }
        if ($request->hasFile('mobile_image')) {
            $popup->mobile_image = $request->file('mobile_image')->store('uploads/popup');
        }
        $popup->link_type = $data['link_type'];
        $popup->link = $data['link'];
        $popup->link_text = $data['link_text'];
        $popup->active = $request->has('active') ? 1 : 0;
        $popup->save();

        self::cache();

        return redirect()->back()->with('success', 'successfully added');
    }

    public function edit(Request $request, $popup_id)
    {
        $popup = Popup::where('id', $popup_id)->firstOrFail();
        if ($request->getMethod() == 'GET') {
            return view('admin.popup.edit', compact('popup'));
        }

        $data = $this->validatePopup($request);

        if ($request->hasFile('desktop_image')) {
            $popup->desktop_image = $request->file('desktop_image')->store('uploads/popup');
        }
        if ($request->hasFile('mobile_image')) {
            $popup->mobile_image = $request->file('mobile_image')->store('uploads/popup');
        }
        $popup->link_type = $data['link_type'];
        $popup->link = $data['link'];
        $popup->link_text = $data['link_text'];
        $popup->active = $request->has('active') ? 1 : 0;
        $popup->save();

        self::cache();

        return redirect()->back()->with('success', 'successfully updated');
    }

    public function del($popup_id)
    {
        Popup::where('id', $popup_id)->delete();
        self::cache();
        return redirect()->back()->with('success', 'successfully deleted');
    }

    /**
     * Validate popup link input and return normalised link_type/link.
     */
    protected function validatePopup(Request $request): array
    {
        $allowedTypes = [Popup::LINK_NONE, Popup::LINK_INTERNAL, Popup::LINK_CUSTOM];
        $allowedInternal = array_values(Popup::internalLinks());

        $validator = Validator::make($request->all(), [
            'link_type' => ['nullable', function ($attribute, $value, $fail) use ($allowedTypes) {
                if (!in_array((string) $value, $allowedTypes, true)) {
                    $fail('Invalid link type.');
                }
            }],
            'link' => ['nullable', 'string', 'max:2048', function ($attribute, $value, $fail) use ($request, $allowedInternal) {
                $type = (string) $request->input('link_type', '');
                $link = trim((string) $value);

                if ($type === Popup::LINK_INTERNAL && !in_array($link, $allowedInternal, true)) {
                    $fail('Please choose a valid internal page.');
                    return;
                }

                if ($type === Popup::LINK_CUSTOM && $link !== '') {
                    $isHttpUrl = filter_var($link, FILTER_VALIDATE_URL)
                        && in_array(strtolower((string) parse_url($link, PHP_URL_SCHEME)), ['http', 'https'], true);
                    if (!$isHttpUrl && !str_starts_with($link, '/')) {
                        $fail('Custom link must be a valid http(s) URL or start with / for a local path.');
                    }
                }
            }],
            'link_text' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors()->all();
            throw \Illuminate\Validation\ValidationException::withMessages(['link' => $errors]);
        }

        $type = (string) $request->input('link_type', Popup::LINK_NONE);
        $link = trim((string) $request->input('link', ''));
        $linkText = trim((string) $request->input('link_text', ''));

        if ($type === Popup::LINK_NONE || $link === '') {
            $type = Popup::LINK_NONE;
            $link = '';
            $linkText = '';
        }

        return ['link_type' => $type, 'link' => $link, 'link_text' => $linkText];
    }

    public static function cache()
    {
        $popups = Popup::where('active', 1)->get();
        file_put_contents(resource_path('views/front/cache/popups.blade.php'), view('admin.templete.popups', compact('popups'))->render());
    }
}
