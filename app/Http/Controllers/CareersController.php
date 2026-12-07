<?php

namespace App\Http\Controllers;

use App\Enums\CareerContentType;
use App\Enums\JobApplicationStatus;
use App\Enums\JobType;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Models\CareerContent;
use App\Models\Job;
use App\Models\JobApplication;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Careers pages — a fixed page built in code (D3). The layout and
 * section order live in the Blade templates; only the roles and the
 * Principles / Benefits / FAQ copy are dynamic, and both ship empty
 * until HR adds them from the admin.
 *
 * Nothing is invented here: the role list shows only jobs HR
 * published, the salary cell renders only when HR entered a figure,
 * and the hiring steps carry no week numbers or time promises until
 * HR confirms them.
 */
class CareersController extends Controller
{
    public function index(Request $request, SettingsService $settings, SeoService $seo): View
    {
        $listable = Job::query()->listable();

        $departments = (clone $listable)->distinct()->orderBy('department')->pluck('department')->all();
        $types = (clone $listable)->distinct()->pluck('type')
            ->map(fn (JobType|string $value): JobType => $value instanceof JobType ? $value : JobType::from($value))
            ->mapWithKeys(fn (JobType $type): array => [$type->value => $type->label()])
            ->all();
        $totalListable = (clone $listable)->count();

        $query = Job::query()->listable();

        $search = trim((string) $request->query('q', ''));
        $department = (string) $request->query('department', '');
        $type = (string) $request->query('type', '');

        if ($search !== '') {
            $query->where(static function (Builder $query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('department', 'like', '%'.$search.'%')
                    ->orWhere('location', 'like', '%'.$search.'%')
                    ->orWhere('summary', 'like', '%'.$search.'%');
            });
        }

        if ($department !== '' && in_array($department, $departments, true)) {
            $query->where('department', $department);
        }

        if ($type !== '' && JobType::tryFrom($type) !== null) {
            $query->where('type', $type);
        }

        $roles = $query->ordered()->get();
        // The ticker rotates the titles of the roles currently listed,
        // so a filtered list never advertises a role it just hid.
        $tickerTitles = $roles->pluck('title')->all();
        $principles = CareerContent::query()->visible(CareerContentType::Principle)->get();
        $benefits = CareerContent::query()->visible(CareerContentType::Benefit)->get();
        $faqs = CareerContent::query()->visible(CareerContentType::Faq)->get();

        $seoData = $seo->simple(
            'Careers',
            'Build your career at Borak Real Estate — see the open roles, how we hire, and what working here means.',
            route('careers.index'),
            'website',
            [['name' => 'Careers', 'item' => route('careers.index')]],
        )->toArray();

        return view('careers.index', [
            'roles' => $roles,
            'totalListable' => $totalListable,
            'departments' => $departments,
            'types' => $types,
            'filters' => ['q' => $search, 'department' => $department, 'type' => $type],
            'tickerTitles' => $tickerTitles,
            'principles' => $principles,
            'benefits' => $benefits,
            'faqs' => $faqs,
            'contact' => $settings->contact(),
            'seo' => $seoData,
        ]);
    }

    public function show(Job $job, SettingsService $settings, SeoService $seo): View
    {
        abort_unless($job->isListable(), 404);

        $moreRoles = Job::query()->listable()
            ->where('id', '!=', $job->id)
            ->orderByRaw('department = ? desc', [$job->department])
            ->ordered()
            ->limit(3)
            ->get();
        $benefits = CareerContent::query()->visible(CareerContentType::Benefit)->get();

        $seoData = $seo->simple(
            $job->title.' — Careers',
            $job->summary ?? 'Apply for '.$job->title.' at Borak Real Estate.',
            route('careers.show', $job),
            'website',
            [
                ['name' => 'Careers', 'item' => route('careers.index')],
                ['name' => $job->title, 'item' => route('careers.show', $job)],
            ],
        )->toArray();

        return view('careers.show', [
            'job' => $job,
            'moreRoles' => $moreRoles,
            'benefits' => $benefits,
            'contact' => $settings->contact(),
            'seo' => $seoData,
        ]);
    }

    public function generalApplication(SettingsService $settings, SeoService $seo): View
    {
        $seoData = $seo->simple(
            'General application — Careers',
            'No open role fits you right now? Send a general application — tell us what you do and attach your CV.',
            route('careers.general-application'),
            'website',
            [
                ['name' => 'Careers', 'item' => route('careers.index')],
                ['name' => 'General application', 'item' => route('careers.general-application')],
            ],
        )->toArray();

        return view('careers.general-application', [
            'contact' => $settings->contact(),
            'seo' => $seoData,
        ]);
    }

    /**
     * Store an application from the public form — either for one
     * role, or a general application with no role.
     *
     * The CV is stored on the private local disk (never in the
     * database) and the row is the record: HR follows it up from the
     * admin inbox. There is no mailer, so no email is promised or
     * sent — the success message says only that the application was
     * received and gives the reference.
     */
    public function store(StoreJobApplicationRequest $request, ?Job $job = null): RedirectResponse
    {
        if ($job !== null) {
            abort_unless($job->isListable(), 404);
        }

        $data = $request->validated();
        $file = $request->file('cv');
        $path = $file->store('job-applications', 'local');

        try {
            $application = JobApplication::create([
                'job_id' => $job?->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'current_role' => $data['current_role'] ?? null,
                'current_company' => $data['current_company'] ?? null,
                'experience_years' => $data['experience_years'] ?? null,
                'expected_salary' => $data['expected_salary'] ?? null,
                'notice_period' => $data['notice_period'] ?? null,
                'profile_url' => $data['profile_url'] ?? null,
                'cover_note' => $data['cover_note'] ?? null,
                'cv_path' => $path,
                'cv_original_name' => $file->getClientOriginalName(),
                'cv_size' => $file->getSize(),
                'consent' => true,
                'status' => JobApplicationStatus::New,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return redirect()->back()->with('application_ref', $application->ref);
    }
}
