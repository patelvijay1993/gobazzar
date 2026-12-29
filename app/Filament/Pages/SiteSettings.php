<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'Site Settings';
    protected static ?string $navigationGroup = 'System';
    protected static ?int    $navigationSort  = 99;
    protected static string  $view            = 'filament.pages.site-settings';

    public bool   $email_verification_required = true;
    public bool   $business_enabled            = true;
    public bool   $hours_12h_format            = false;
    public bool   $ai_assistant_enabled        = true;
    public bool   $coming_soon_mode            = false;
    public bool   $maintenance_mode            = false;
    public string $coming_soon_date            = '';
    public string $coming_soon_start_date      = '';

    // Social Links
    public string $social_facebook  = '';
    public string $social_instagram = '';
    public string $social_twitter   = '';
    public string $social_whatsapp  = '';
    public string $social_youtube   = '';

    // Contact Info
    public string $contact_support_email  = '';
    public string $contact_ads_email      = '';
    public string $contact_whatsapp       = '';
    public string $contact_hours          = '';
    public string $contact_response_time  = '';

    // SEO settings
    public string $seo_site_title         = '';
    public string $seo_tagline            = '';
    public string $seo_meta_description   = '';
    public mixed  $seo_og_image            = '';
    public string $seo_og_image_url        = ''; // saved URL shown as preview
    public string $seo_google_verification = '';
    public string $seo_google_analytics   = '';
    public string $seo_facebook_pixel     = '';

    public string $app_name              = '';
    public string $app_url               = '';
    public string $openai_api_key        = '';
    public string $google_vision_api_key = '';
    public string $google_places_api_key = '';
    public string $gemini_api_key        = '';
    public string $groq_api_key          = '';
    public string $groq_api_key1         = '';

    // API key verification statuses: '' | 'valid' | 'invalid'
    public string $status_openai         = '';
    public string $status_vision         = '';
    public string $status_gemini         = '';
    public string $status_groq           = '';
    public string $status_groq1          = '';
    public string $status_places         = '';
    public string $stripe_key            = '';
    public string $stripe_secret         = '';
    public string $stripe_webhook_secret = '';
    public string $google_client_id      = '';
    public string $google_client_secret  = '';
    public string $filesystem_disk       = 'public';
    public string $aws_access_key_id     = '';
    public string $aws_secret_access_key = '';
    public string $aws_default_region    = '';
    public string $aws_bucket            = '';
    public string $aws_use_path_style    = 'false';
    public string $mail_mailer           = 'smtp';
    public string $mail_scheme           = 'smtps';
    public string $mail_host             = '';
    public string $mail_port             = '465';
    public string $mail_username         = '';
    public string $mail_password         = '';
    public string $mail_from_address     = '';
    public string $mail_from_name        = '';

    // Free trial for new users
    public string $trial_plan_slug       = '';
    public string $trial_duration_months = '3';

    // Auto data sync (Jobs via Adzuna, Events via Ticketmaster)
    public string $jobs_sync_hours   = '6';
    public string $events_sync_hours = '6';

    public function mount(): void
    {
        $this->email_verification_required = Setting::bool('email_verification_required', true);
        $this->business_enabled            = Setting::bool('business_enabled', true);
        $this->hours_12h_format            = Setting::bool('hours_12h_format', false);
        $this->ai_assistant_enabled        = Setting::bool('ai_assistant_enabled', true);
        $this->coming_soon_mode            = Setting::bool('coming_soon_mode', false);
        $this->maintenance_mode            = Setting::bool('maintenance_mode', false);
        $this->coming_soon_date            = Setting::get('coming_soon_date', '');
        $this->coming_soon_start_date      = Setting::get('coming_soon_start_date', '');

        // Social Links
        $this->social_facebook  = Setting::get('social_facebook', '');
        $this->social_instagram = Setting::get('social_instagram', '');
        $this->social_twitter   = Setting::get('social_twitter', '');
        $this->social_whatsapp  = Setting::get('social_whatsapp', '');
        $this->social_youtube   = Setting::get('social_youtube', '');

        // Contact Info
        $this->contact_support_email = Setting::get('contact_support_email', 'support@gobazaar.ca');
        $this->contact_ads_email     = Setting::get('contact_ads_email', 'ads@gobazaar.ca');
        $this->contact_whatsapp      = Setting::get('contact_whatsapp', '+1 (437) 000-0000');
        $this->contact_hours         = Setting::get('contact_hours', 'Mon–Fri, 9am–6pm EST');
        $this->contact_response_time = Setting::get('contact_response_time', '1–2 Business Days');

        // SEO
        $this->seo_site_title          = Setting::get('seo_site_title', 'GoBazaar');
        $this->seo_tagline             = Setting::get('seo_tagline', "Canada's #1 Community Marketplace");
        $this->seo_meta_description    = Setting::get('seo_meta_description', '');
        $this->seo_og_image     = []; // FileUpload always starts empty; preview shown via seo_og_image_url
        $this->seo_og_image_url = Setting::get('seo_og_image', '');
        $this->seo_google_verification = Setting::get('seo_google_verification', '');
        $this->seo_google_analytics    = Setting::get('seo_google_analytics', '');
        $this->seo_facebook_pixel      = Setting::get('seo_facebook_pixel', '');

        $this->app_name              = $this->readEnvValue('APP_NAME') ?: 'GoBazaar';
        $this->app_url               = $this->readEnvValue('APP_URL');
        $this->openai_api_key        = $this->readEnvValue('OPENAI_API_KEY');
        $this->google_vision_api_key = $this->readEnvValue('GOOGLE_VISION_API_KEY');
        $this->google_places_api_key = $this->readEnvValue('GOOGLE_PLACES_API_KEY');
        $this->gemini_api_key        = $this->readEnvValue('GEMINI_API_KEY');
        $this->groq_api_key          = $this->readEnvValue('GROQ_API_KEY');
        $this->groq_api_key1         = $this->readEnvValue('GROQ_API_KEY1');
        $this->stripe_key            = $this->readEnvValue('STRIPE_KEY');
        $this->stripe_secret         = $this->readEnvValue('STRIPE_SECRET');
        $this->stripe_webhook_secret = $this->readEnvValue('STRIPE_WEBHOOK_SECRET');
        $this->google_client_id      = $this->readEnvValue('GOOGLE_CLIENT_ID');
        $this->google_client_secret  = $this->readEnvValue('GOOGLE_CLIENT_SECRET');
        $this->filesystem_disk       = $this->readEnvValue('FILESYSTEM_DISK') ?: 'public';
        $this->aws_access_key_id     = $this->readEnvValue('AWS_ACCESS_KEY_ID');
        $this->aws_secret_access_key = $this->readEnvValue('AWS_SECRET_ACCESS_KEY');
        $this->aws_default_region    = $this->readEnvValue('AWS_DEFAULT_REGION') ?: 'us-east-1';
        $this->aws_bucket            = $this->readEnvValue('AWS_BUCKET');
        $this->aws_use_path_style    = $this->readEnvValue('AWS_USE_PATH_STYLE_ENDPOINT') ?: 'false';
        $this->mail_mailer           = $this->readEnvValue('MAIL_MAILER') ?: 'smtp';
        $this->mail_scheme           = $this->readEnvValue('MAIL_SCHEME') ?: 'smtp';
        $this->mail_host             = $this->readEnvValue('MAIL_HOST');
        $this->mail_port             = $this->readEnvValue('MAIL_PORT') ?: '465';
        $this->mail_username         = $this->readEnvValue('MAIL_USERNAME');
        $this->mail_password         = $this->readEnvValue('MAIL_PASSWORD');
        $this->mail_from_address     = trim($this->readEnvValue('MAIL_FROM_ADDRESS'), '"');
        $raw_from_name               = trim($this->readEnvValue('MAIL_FROM_NAME'), '"');
        $this->mail_from_name        = ($raw_from_name === '${APP_NAME}') ? config('app.name') : $raw_from_name;

        // Free trial
        $this->trial_plan_slug       = Setting::get('trial_plan_slug', '');
        $this->trial_duration_months = Setting::get('trial_duration_months', '3');

        // Auto data sync
        $this->jobs_sync_hours   = Setting::get('jobs_sync_hours', '6');
        $this->events_sync_hours = Setting::get('events_sync_hours', '6');
    }

    private function readEnvValue(string $key): string
    {
        $content = file_get_contents(base_path('.env'));
        if (preg_match("/^{$key}=(.*)$/m", $content, $m)) {
            return trim($m[1]);
        }
        return '';
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('General')
                    ->description('Basic application settings.')
                    ->icon('heroicon-o-globe-alt')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('app_name')
                                ->label('Site Name')
                                ->placeholder('GoBazaar')
                                ->helperText('Application name shown in emails and browser tabs.')
                                ->maxLength(100),

                            TextInput::make('app_url')
                                ->label('App URL')
                                ->placeholder('https://gobazaar.ca')
                                ->helperText('Full URL of the site including https://')
                                ->maxLength(200),
                        ]),
                    ]),

                Section::make('Site Mode')
                    ->description('Control site visibility. Coming Soon shows a launch countdown. Maintenance shows a "We\'ll be back" page. Admins always bypass both modes.')
                    ->icon('heroicon-o-signal')
                    ->collapsible()
                    ->collapsed(false)
                    ->schema([
                        Grid::make(2)->schema([
                            Toggle::make('coming_soon_mode')
                                ->label('🚀 Coming Soon Mode')
                                ->helperText('When ON — all visitors see the Coming Soon page with countdown. Admins can still access the site.')
                                ->onColor('warning')
                                ->offColor('gray'),

                            Toggle::make('maintenance_mode')
                                ->label('🔧 Maintenance Mode')
                                ->helperText('When ON — visitors see the Maintenance page. Admins bypass it.')
                                ->onColor('danger')
                                ->offColor('gray'),
                        ]),

                        Grid::make(2)->schema([
                            DateTimePicker::make('coming_soon_date')
                                ->label('Launch Date & Time')
                                ->helperText('Countdown timer will count down to this date.')
                                ->placeholder('Pick launch date...')
                                ->nullable(),

                            DateTimePicker::make('coming_soon_start_date')
                                ->label('Countdown Start Date')
                                ->helperText('Used to calculate progress bar. Set to when you enabled Coming Soon.')
                                ->placeholder('Pick start date...')
                                ->nullable(),
                        ]),
                    ]),

                Section::make('Features')
                    ->description('Enable or disable site features. Disabled features show a "Coming Soon" popup to users.')
                    ->collapsible()
                    ->collapsed(false)
                    ->schema([
                        Toggle::make('business_enabled')
                            ->label('My Business / Business Directory')
                            ->helperText('When OFF — users see a "Coming Soon" popup when they click My Business.')
                            ->onColor('success')
                            ->offColor('danger'),

                        Toggle::make('hours_12h_format')
                            ->label('12-Hour Business Hours Display')
                            ->helperText('When ON — business hours show as "2:30 PM" on business pages. When OFF — shown as "14:30" (24-hour).')
                            ->onColor('success')
                            ->offColor('danger'),

                        Toggle::make('ai_assistant_enabled')
                            ->label('AI Assistant Chatbot')
                            ->helperText('When ON — floating 🤖 button appears on all pages. Users can search listings, jobs, events by natural language.')
                            ->onColor('success')
                            ->offColor('danger'),
                    ]),

                Section::make('Social Media Links')
                    ->description('Footer social media icons. Leave blank to hide.')
                    ->icon('heroicon-o-share')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('social_facebook')
                                ->label('Facebook URL')
                                ->placeholder('https://facebook.com/gobazaar')
                                ->url()->maxLength(200),
                            TextInput::make('social_instagram')
                                ->label('Instagram URL')
                                ->placeholder('https://instagram.com/gobazaar')
                                ->url()->maxLength(200),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('social_twitter')
                                ->label('Twitter / X URL')
                                ->placeholder('https://x.com/gobazaar')
                                ->url()->maxLength(200),
                            TextInput::make('social_whatsapp')
                                ->label('WhatsApp Number')
                                ->placeholder('+1 437 000 0000')
                                ->maxLength(20),
                        ]),
                        TextInput::make('social_youtube')
                            ->label('YouTube URL')
                            ->placeholder('https://youtube.com/@gobazaar')
                            ->url()->maxLength(200),
                    ]),

                Section::make('Contact Information')
                    ->description('Details shown on the Contact Us page.')
                    ->icon('heroicon-o-phone')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('contact_support_email')
                                ->label('Support Email')
                                ->placeholder('support@gobazaar.ca')
                                ->email()
                                ->maxLength(100),

                            TextInput::make('contact_ads_email')
                                ->label('Advertising Email')
                                ->placeholder('ads@gobazaar.ca')
                                ->email()
                                ->maxLength(100),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('contact_whatsapp')
                                ->label('WhatsApp Number')
                                ->placeholder('+1 (437) 000-0000')
                                ->maxLength(30),

                            TextInput::make('contact_hours')
                                ->label('Business Hours')
                                ->placeholder('Mon–Fri, 9am–6pm EST')
                                ->maxLength(60),
                        ]),
                        TextInput::make('contact_response_time')
                            ->label('Response Time')
                            ->placeholder('1–2 Business Days')
                            ->maxLength(60),
                    ]),

                Section::make('SEO & Google')
                    ->description('Search engine optimization, Google Search Console verification, and analytics tracking.')
                    ->icon('heroicon-o-magnifying-glass-circle')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('seo_site_title')
                                ->label('Site Name')
                                ->placeholder('GoBazaar')
                                ->helperText('Appears in browser tab and search results.')
                                ->maxLength(100),

                            TextInput::make('seo_tagline')
                                ->label('Tagline')
                                ->placeholder("Canada's #1 Community Marketplace")
                                ->helperText('Short description shown in search results title.')
                                ->maxLength(100),
                        ]),

                        Textarea::make('seo_meta_description')
                            ->label('Default Meta Description')
                            ->placeholder('GoBazaar — Find classifieds, jobs, events, and businesses across Canada.')
                            ->helperText('Shown in Google search results. Keep it 120–160 characters.')
                            ->rows(2)
                            ->maxLength(200),

                        Forms\Components\Placeholder::make('og_image_preview')
                            ->label('Current OG Image')
                            ->content(fn () => $this->seo_og_image_url
                                ? new \Illuminate\Support\HtmlString(
                                    '<img src="'.e($this->seo_og_image_url).'" style="max-width:100%;height:auto;border-radius:8px;border:1px solid #e5e7eb" onerror="this.style.display=\'none\';this.nextSibling.style.display=\'block\'">'
                                    .'<div style="display:none;padding:10px;background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;font-size:12px;color:#dc2626;word-break:break-all">'
                                    .'⚠️ Image could not load. Saved URL:<br><code>'.e($this->seo_og_image_url).'</code></div>'
                                )
                                : new \Illuminate\Support\HtmlString('<span style="color:#9ca3af;font-size:13px">No image set</span>')
                            )
                            ->columnSpanFull()
                            ->visible(fn () => !empty($this->seo_og_image_url)),

                        Forms\Components\Placeholder::make('og_image_upload_notice')
                            ->label('Upload / Replace OG Image')
                            ->content(new \Illuminate\Support\HtmlString(
                                '<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:12px 16px;font-size:13px;color:#1d4ed8">'
                                .'<strong>👇 Use the OG Image Upload form below the Save button</strong> to upload a new image. '
                                .'It saves directly to local server storage — no S3 required.'
                                .'</div>'
                            ))
                            ->columnSpanFull(),

                        TextInput::make('seo_google_verification')
                            ->label('Google Search Console Verification Code')
                            ->placeholder('xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx')
                            ->helperText('Only the content="..." value from the Google meta tag. Example: abc123def456...')
                            ->maxLength(200),

                        TextInput::make('seo_google_analytics')
                            ->label('Google Analytics 4 — Measurement ID')
                            ->placeholder('G-XXXXXXXXXX')
                            ->helperText('Get from analytics.google.com → Admin → Data Streams → Measurement ID')
                            ->maxLength(50),

                        TextInput::make('seo_facebook_pixel')
                            ->label('Facebook Pixel ID')
                            ->placeholder('123456789012345')
                            ->helperText('From Facebook Business Manager → Events Manager → Pixel ID')
                            ->maxLength(50),
                    ]),

                Section::make('Authentication')
                    ->description('Control how users authenticate on GoBazaar.')
                    ->collapsible()
                    ->schema([
                        Toggle::make('email_verification_required')
                            ->label('Email Verification Required')
                            ->helperText('When ON — users must verify their email before logging in. When OFF — users can log in immediately after registering.')
                            ->onColor('success')
                            ->offColor('danger'),
                    ]),

                Section::make('Free Trial for New Users')
                    ->description('Automatically grant new registering users a paid plan for a set number of months. Leave plan blank to disable.')
                    ->icon('heroicon-o-gift')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('trial_plan_slug')
                                ->label('Trial Plan')
                                ->options(fn () => \App\Models\Plan::where('is_active', true)->orderBy('sort_order')->pluck('name', 'slug')->prepend('— No trial (disabled) —', '')->toArray())
                                ->helperText('Plan new users receive for free on sign-up. Select "No trial" to disable.'),

                            TextInput::make('trial_duration_months')
                                ->label('Duration (months)')
                                ->numeric()
                                ->default(3)
                                ->minValue(1)
                                ->maxValue(120)
                                ->helperText('How many months the free trial lasts.'),
                        ]),
                    ]),

                Section::make('Data Sync (Jobs & Events)')
                    ->description('How often GoBazaar automatically pulls new Job postings (Adzuna) and Events (Ticketmaster) for active cities. Takes effect on the next scheduler tick — no deploy needed.')
                    ->icon('heroicon-o-arrow-path')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('jobs_sync_hours')
                                ->label('Jobs Sync Frequency')
                                ->options([
                                    '1'  => 'Every hour',
                                    '3'  => 'Every 3 hours',
                                    '6'  => 'Every 6 hours',
                                    '12' => 'Every 12 hours',
                                    '24' => 'Once a day',
                                    '0'  => 'Disabled',
                                ])
                                ->helperText('Lower = fresher jobs, but uses more of your Adzuna API quota.'),

                            Select::make('events_sync_hours')
                                ->label('Events Sync Frequency')
                                ->options([
                                    '1'  => 'Every hour',
                                    '3'  => 'Every 3 hours',
                                    '6'  => 'Every 6 hours',
                                    '12' => 'Every 12 hours',
                                    '24' => 'Once a day',
                                    '0'  => 'Disabled',
                                ])
                                ->helperText('Lower = fresher events, but uses more of your Ticketmaster API quota.'),
                        ]),
                    ]),

                Section::make('AI API Keys')
                    ->description('Keys are stored securely in the .env file. Leave blank to disable that AI feature.')
                    ->icon('heroicon-o-cpu-chip')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Forms\Components\Grid::make(2)->schema([
                            TextInput::make('openai_api_key')
                                ->label('OpenAI API Key')
                                ->helperText('Used for content moderation (text flagging). Get from platform.openai.com')
                                ->placeholder('sk-proj-...')
                                ->password()->revealable()->maxLength(200),
                            Forms\Components\Placeholder::make('status_openai')
                                ->label('Status')
                                ->content(fn () => match($this->status_openai) {
                                    'valid'   => new \Illuminate\Support\HtmlString('<span style="color:#16a34a;font-weight:700">✅ Valid</span>'),
                                    'invalid' => new \Illuminate\Support\HtmlString('<span style="color:#dc2626;font-weight:700">❌ Invalid / Failed</span>'),
                                    default   => new \Illuminate\Support\HtmlString('<span style="color:#6b7280">— not tested</span>'),
                                })
                                ->extraAttributes(['style' => 'padding-top:28px']),
                        ])->columnSpanFull(),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('verify_openai')
                                ->label('Verify OpenAI Key')->icon('heroicon-o-check-circle')->color('gray')->size('sm')
                                ->action(function (Forms\Get $get) {
                                    $key = $get('openai_api_key');
                                    if (!$key) { Notification::make()->title('No key entered')->warning()->send(); return; }
                                    try {
                                        $r = Http::withToken($key)->timeout(8)->get('https://api.openai.com/v1/models');
                                        $this->status_openai = $r->status() === 200 ? 'valid' : 'invalid';
                                    } catch (\Exception $e) { $this->status_openai = 'invalid'; }
                                }),
                        ])->columnSpanFull(),

                        Forms\Components\Grid::make(2)->schema([
                            TextInput::make('google_vision_api_key')
                                ->label('Google Vision API Key')
                                ->helperText('Used for image moderation. Get from console.cloud.google.com')
                                ->placeholder('AIzaSy...')
                                ->password()->revealable()->maxLength(200),
                            Forms\Components\Placeholder::make('status_vision')
                                ->label('Status')
                                ->content(fn () => match($this->status_vision) {
                                    'valid'   => new \Illuminate\Support\HtmlString('<span style="color:#16a34a;font-weight:700">✅ Valid</span>'),
                                    'invalid' => new \Illuminate\Support\HtmlString('<span style="color:#dc2626;font-weight:700">❌ Invalid / Failed</span>'),
                                    default   => new \Illuminate\Support\HtmlString('<span style="color:#6b7280">— not tested</span>'),
                                })
                                ->extraAttributes(['style' => 'padding-top:28px']),
                        ])->columnSpanFull(),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('verify_vision')
                                ->label('Verify Google Vision Key')->icon('heroicon-o-check-circle')->color('gray')->size('sm')
                                ->action(function (Forms\Get $get) {
                                    $key = $get('google_vision_api_key');
                                    if (!$key) { Notification::make()->title('No key entered')->warning()->send(); return; }
                                    try {
                                        $r = Http::timeout(8)->post("https://vision.googleapis.com/v1/images:annotate?key={$key}", [
                                            'requests' => [['image' => ['source' => ['imageUri' => 'https://www.google.com/images/branding/googlelogo/1x/googlelogo_color_272x92dp.png']], 'features' => [['type' => 'LABEL_DETECTION', 'maxResults' => 1]]]],
                                        ]);
                                        $this->status_vision = !isset($r->json()['error']) ? 'valid' : 'invalid';
                                    } catch (\Exception $e) { $this->status_vision = 'invalid'; }
                                }),
                        ])->columnSpanFull(),

                        Forms\Components\Grid::make(2)->schema([
                            TextInput::make('gemini_api_key')
                                ->label('Gemini API Key')
                                ->helperText('Used for AI content generation (business descriptions). Get from aistudio.google.com')
                                ->placeholder('AIzaSy...')
                                ->password()->revealable()->maxLength(200),
                            Forms\Components\Placeholder::make('status_gemini')
                                ->label('Status')
                                ->content(fn () => match($this->status_gemini) {
                                    'valid'   => new \Illuminate\Support\HtmlString('<span style="color:#16a34a;font-weight:700">✅ Valid</span>'),
                                    'invalid' => new \Illuminate\Support\HtmlString('<span style="color:#dc2626;font-weight:700">❌ Invalid / Failed</span>'),
                                    default   => new \Illuminate\Support\HtmlString('<span style="color:#6b7280">— not tested</span>'),
                                })
                                ->extraAttributes(['style' => 'padding-top:28px']),
                        ])->columnSpanFull(),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('verify_gemini')
                                ->label('Verify Gemini Key')->icon('heroicon-o-check-circle')->color('gray')->size('sm')
                                ->action(function (Forms\Get $get) {
                                    $key = $get('gemini_api_key');
                                    if (!$key) { Notification::make()->title('No key entered')->warning()->send(); return; }
                                    try {
                                        $r = Http::timeout(10)->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$key}", [
                                            'contents' => [['parts' => [['text' => 'Say OK']]]],
                                        ]);
                                        $this->status_gemini = isset($r->json()['candidates']) ? 'valid' : 'invalid';
                                    } catch (\Exception $e) { $this->status_gemini = 'invalid'; }
                                }),
                        ])->columnSpanFull(),

                        Forms\Components\Grid::make(2)->schema([
                            TextInput::make('groq_api_key')
                                ->label('Groq API Key')
                                ->helperText('Used for fast AI content generation (business descriptions fallback). Get from console.groq.com')
                                ->placeholder('gsk_...')
                                ->password()->revealable()->maxLength(200),
                            Forms\Components\Placeholder::make('status_groq')
                                ->label('Status')
                                ->content(fn () => match($this->status_groq) {
                                    'valid'   => new \Illuminate\Support\HtmlString('<span style="color:#16a34a;font-weight:700">✅ Valid</span>'),
                                    'invalid' => new \Illuminate\Support\HtmlString('<span style="color:#dc2626;font-weight:700">❌ Invalid / Failed</span>'),
                                    default   => new \Illuminate\Support\HtmlString('<span style="color:#6b7280">— not tested</span>'),
                                })
                                ->extraAttributes(['style' => 'padding-top:28px']),
                        ])->columnSpanFull(),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('verify_groq')
                                ->label('Verify Groq Key')->icon('heroicon-o-check-circle')->color('gray')->size('sm')
                                ->action(function (Forms\Get $get) {
                                    $key = $get('groq_api_key');
                                    if (!$key) { Notification::make()->title('No key entered')->warning()->send(); return; }
                                    try {
                                        $r = Http::withToken($key)->timeout(8)->get('https://api.groq.com/openai/v1/models');
                                        $this->status_groq = $r->status() === 200 ? 'valid' : 'invalid';
                                    } catch (\Exception $e) { $this->status_groq = 'invalid'; }
                                }),
                        ])->columnSpanFull(),

                        Forms\Components\Grid::make(2)->schema([
                            TextInput::make('groq_api_key1')
                                ->label('Groq API Key (Backup)')
                                ->helperText('Backup Groq key used when primary key hits rate limit.')
                                ->placeholder('gsk_...')
                                ->password()->revealable()->maxLength(200),
                            Forms\Components\Placeholder::make('status_groq1')
                                ->label('Status')
                                ->content(fn () => match($this->status_groq1) {
                                    'valid'   => new \Illuminate\Support\HtmlString('<span style="color:#16a34a;font-weight:700">✅ Valid</span>'),
                                    'invalid' => new \Illuminate\Support\HtmlString('<span style="color:#dc2626;font-weight:700">❌ Invalid / Failed</span>'),
                                    default   => new \Illuminate\Support\HtmlString('<span style="color:#6b7280">— not tested</span>'),
                                })
                                ->extraAttributes(['style' => 'padding-top:28px']),
                        ])->columnSpanFull(),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('verify_groq1')
                                ->label('Verify Groq Backup Key')->icon('heroicon-o-check-circle')->color('gray')->size('sm')
                                ->action(function (Forms\Get $get) {
                                    $key = $get('groq_api_key1');
                                    if (!$key) { Notification::make()->title('No key entered')->warning()->send(); return; }
                                    try {
                                        $r = Http::withToken($key)->timeout(8)->get('https://api.groq.com/openai/v1/models');
                                        $this->status_groq1 = $r->status() === 200 ? 'valid' : 'invalid';
                                    } catch (\Exception $e) { $this->status_groq1 = 'invalid'; }
                                }),
                        ])->columnSpanFull(),

                        Forms\Components\Grid::make(2)->schema([
                            TextInput::make('google_places_api_key')
                                ->label('Google Places API Key')
                                ->helperText('Used for Lead Finder. Enable "Places API" + "Geocoding API" in Google Cloud Console. Key must allow server-side calls — remove HTTP referrer restrictions or add a separate unrestricted server key.')
                                ->placeholder('AIzaSy...')
                                ->password()->revealable()->maxLength(200),
                            Forms\Components\Placeholder::make('status_places')
                                ->label('Status')
                                ->content(fn () => match($this->status_places) {
                                    'valid'   => new \Illuminate\Support\HtmlString('<span style="color:#16a34a;font-weight:700">✅ Valid</span>'),
                                    'invalid' => new \Illuminate\Support\HtmlString('<span style="color:#dc2626;font-weight:700">❌ Invalid / Failed</span>'),
                                    default   => new \Illuminate\Support\HtmlString('<span style="color:#6b7280">— not tested</span>'),
                                })
                                ->extraAttributes(['style' => 'padding-top:28px']),
                        ])->columnSpanFull(),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('verify_places')
                                ->label('Verify Google Places Key')->icon('heroicon-o-check-circle')->color('gray')->size('sm')
                                ->action(function (Forms\Get $get) {
                                    $key = $get('google_places_api_key');
                                    if (!$key) { Notification::make()->title('No key entered')->warning()->send(); return; }
                                    try {
                                        // Use Geocoding API (no referrer restriction issues for server-side calls)
                                        $r = Http::timeout(8)->get("https://maps.googleapis.com/maps/api/geocode/json?address=Toronto,Canada&key={$key}");
                                        $s = $r->json()['status'] ?? '';
                                        if (in_array($s, ['OK', 'ZERO_RESULTS'])) {
                                            $this->status_places = 'valid';
                                        } else {
                                            $error = $r->json()['error_message'] ?? $s;
                                            $this->status_places = 'invalid';
                                            Notification::make()->title('API Error: ' . $error)
                                                ->body('Make sure "Maps Geocoding API" is enabled in Google Cloud Console, and the key has no HTTP referrer restriction (server-side calls have no Referer header).')
                                                ->warning()->send();
                                        }
                                    } catch (\Exception $e) { $this->status_places = 'invalid'; }
                                }),
                        ])->columnSpanFull(),
                    ]),

                Section::make('Stripe Payments')
                    ->description('Stripe keys for subscription and payment processing. Get from dashboard.stripe.com')
                    ->icon('heroicon-o-credit-card')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('stripe_key')
                            ->label('Publishable Key')
                            ->helperText('Frontend key (pk_test_... or pk_live_...)')
                            ->placeholder('pk_test_...')
                            ->password()
                            ->revealable()
                            ->maxLength(300),

                        TextInput::make('stripe_secret')
                            ->label('Secret Key')
                            ->helperText('Backend secret key (sk_test_... or sk_live_...)')
                            ->placeholder('sk_test_...')
                            ->password()
                            ->revealable()
                            ->maxLength(300),

                        TextInput::make('stripe_webhook_secret')
                            ->label('Webhook Secret')
                            ->helperText('Webhook signing secret (whsec_...). Set in Stripe Dashboard → Webhooks')
                            ->placeholder('whsec_...')
                            ->password()
                            ->revealable()
                            ->maxLength(300),
                    ]),

                Section::make('Google OAuth (Login with Google)')
                    ->description('Allow users to register and login using their Google account.')
                    ->icon('heroicon-o-user-circle')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('google_client_id')
                                ->label('Google Client ID')
                                ->placeholder('xxxxxxxxxx-xxxx.apps.googleusercontent.com')
                                ->password()->revealable()->maxLength(300),
                            TextInput::make('google_client_secret')
                                ->label('Google Client Secret')
                                ->placeholder('GOCSPX-...')
                                ->password()->revealable()->maxLength(200),
                        ]),
                        Forms\Components\Placeholder::make('google_redirect_info')
                            ->label('Authorized Redirect URI')
                            ->content(fn () => new \Illuminate\Support\HtmlString(
                                '<code style="background:#f3f4f6;padding:6px 12px;border-radius:6px;font-size:13px">'
                                . rtrim(config('app.url'), '/') . '/auth/google/callback'
                                . '</code><br><span style="font-size:12px;color:#6b7280">Add this URL in Google Console → APIs & Services → Credentials → OAuth 2.0 Client → Authorized redirect URIs</span>'
                            )),
                    ]),

                Section::make('AWS / S3 Storage')
                    ->description('File storage configuration. Switch between local storage and Amazon S3.')
                    ->icon('heroicon-o-cloud-arrow-up')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Select::make('filesystem_disk')
                            ->label('Storage Driver')
                            ->helperText('Where uploaded files (images, logos) are stored.')
                            ->options([
                                'public' => '💾 Local (public disk)',
                                's3'     => '☁️ Amazon S3',
                            ])
                            ->required(),

                        TextInput::make('aws_access_key_id')
                            ->label('AWS Access Key ID')
                            ->placeholder('AKIA...')
                            ->password()
                            ->revealable()
                            ->maxLength(200),

                        TextInput::make('aws_secret_access_key')
                            ->label('AWS Secret Access Key')
                            ->placeholder('your-secret-key')
                            ->password()
                            ->revealable()
                            ->maxLength(200),

                        TextInput::make('aws_default_region')
                            ->label('AWS Region')
                            ->placeholder('us-east-1')
                            ->maxLength(50),

                        TextInput::make('aws_bucket')
                            ->label('S3 Bucket Name')
                            ->placeholder('my-bucket')
                            ->maxLength(100),

                        Select::make('aws_use_path_style')
                            ->label('Use Path Style Endpoint')
                            ->helperText('Enable for local S3-compatible storage (MinIO etc). Keep false for real AWS.')
                            ->options([
                                'false' => 'false (standard — use for AWS)',
                                'true'  => 'true (path-style — use for MinIO/local)',
                            ]),
                    ]),

                Section::make('Mail / SMTP')
                    ->description('Outgoing email configuration for verification emails, notifications, and password resets.')
                    ->collapsible()
                    ->collapsed()
                    ->icon('heroicon-o-envelope')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('mail_mailer')
                                ->label('Mail Driver')
                                ->options([
                                    'smtp'     => 'SMTP',
                                    'sendmail' => 'Sendmail',
                                    'mailgun'  => 'Mailgun',
                                    'ses'      => 'Amazon SES',
                                    'log'      => 'Log (testing only)',
                                    'array'    => 'Array (testing only)',
                                ])
                                ->required(),

                            Select::make('mail_scheme')
                                ->label('Encryption')
                                ->options([
                                    'smtps' => 'SMTPS / SSL (port 465)',
                                    'smtp'  => 'STARTTLS (port 587)',
                                    ''      => 'None (port 25)',
                                ])
                                ->helperText('Use STARTTLS for Gmail/port 587. Use SMTPS/SSL for port 465.'),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('mail_host')
                                ->label('SMTP Host')
                                ->placeholder('smtp.resend.com')
                                ->maxLength(200),

                            TextInput::make('mail_port')
                                ->label('SMTP Port')
                                ->placeholder('465')
                                ->maxLength(10),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('mail_username')
                                ->label('Username')
                                ->placeholder('resend / apikey / your@email.com')
                                ->maxLength(200),

                            TextInput::make('mail_password')
                                ->label('Password / API Key')
                                ->placeholder('re_... / your-api-key')
                                ->password()
                                ->revealable()
                                ->maxLength(300),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('mail_from_address')
                                ->label('From Address')
                                ->placeholder('noreply@yourdomain.com')
                                ->email()
                                ->maxLength(200),

                            TextInput::make('mail_from_name')
                                ->label('From Name')
                                ->placeholder('GoBazaar')
                                ->maxLength(100),
                        ]),
                    ]),
            ])
            ->statePath(null);
    }

    public function save(): void
    {
        // Save DB settings
        Setting::set('email_verification_required', $this->email_verification_required ? '1' : '0');
        Setting::set('business_enabled', $this->business_enabled ? '1' : '0');
        Setting::set('hours_12h_format', $this->hours_12h_format ? '1' : '0');
        Setting::set('ai_assistant_enabled', $this->ai_assistant_enabled ? '1' : '0');
        Setting::set('coming_soon_mode', $this->coming_soon_mode ? '1' : '0');
        Setting::set('maintenance_mode', $this->maintenance_mode ? '1' : '0');
        Setting::set('coming_soon_date', $this->coming_soon_date ?? '');
        Setting::set('coming_soon_start_date', $this->coming_soon_start_date ?? '');

        // Social Links
        Setting::set('social_facebook',  $this->social_facebook);
        Setting::set('social_instagram', $this->social_instagram);
        Setting::set('social_twitter',   $this->social_twitter);
        Setting::set('social_whatsapp',  $this->social_whatsapp);
        Setting::set('social_youtube',   $this->social_youtube);

        // Contact Info
        Setting::set('contact_support_email', $this->contact_support_email);
        Setting::set('contact_ads_email',     $this->contact_ads_email);
        Setting::set('contact_whatsapp',      $this->contact_whatsapp);
        Setting::set('contact_hours',         $this->contact_hours);
        Setting::set('contact_response_time', $this->contact_response_time);

        // SEO settings
        Setting::set('seo_site_title',          $this->seo_site_title);
        Setting::set('seo_tagline',             $this->seo_tagline);
        Setting::set('seo_meta_description',    $this->seo_meta_description);
        // OG image is handled by the standalone upload form (route admin.og-image.upload)
        // Just reload the current saved URL so the preview stays fresh
        $this->seo_og_image_url = Setting::get('seo_og_image', '');
        Setting::set('seo_google_verification', $this->seo_google_verification);
        Setting::set('seo_google_analytics',    $this->seo_google_analytics);
        Setting::set('seo_facebook_pixel',      $this->seo_facebook_pixel);

        // Free trial
        Setting::set('trial_plan_slug',       $this->trial_plan_slug ?? '');
        Setting::set('trial_duration_months', (string) ($this->trial_duration_months ?: '3'));

        // Auto data sync
        Setting::set('jobs_sync_hours',   (string) ($this->jobs_sync_hours ?: '6'));
        Setting::set('events_sync_hours', (string) ($this->events_sync_hours ?: '6'));

        // Update .env file for AI keys
        $this->updateEnv([
            'APP_NAME'              => $this->app_name,
            'APP_URL'               => $this->app_url,
            'OPENAI_API_KEY'        => $this->openai_api_key,
            'GOOGLE_VISION_API_KEY' => $this->google_vision_api_key,
            'GOOGLE_PLACES_API_KEY' => $this->google_places_api_key,
            'GEMINI_API_KEY'        => $this->gemini_api_key,
            'GROQ_API_KEY'          => $this->groq_api_key,
            'GROQ_API_KEY1'         => $this->groq_api_key1,
            'STRIPE_KEY'                  => $this->stripe_key,
            'STRIPE_SECRET'               => $this->stripe_secret,
            'STRIPE_WEBHOOK_SECRET'       => $this->stripe_webhook_secret,
            'GOOGLE_CLIENT_ID'            => $this->google_client_id,
            'GOOGLE_CLIENT_SECRET'        => $this->google_client_secret,
            'GOOGLE_REDIRECT_URI'         => rtrim(config('app.url'), '/') . '/auth/google/callback',
            'FILESYSTEM_DISK'             => $this->filesystem_disk,
            'AWS_ACCESS_KEY_ID'           => $this->aws_access_key_id,
            'AWS_SECRET_ACCESS_KEY'       => $this->aws_secret_access_key,
            'AWS_DEFAULT_REGION'          => $this->aws_default_region,
            'AWS_BUCKET'                  => $this->aws_bucket,
            'AWS_USE_PATH_STYLE_ENDPOINT' => $this->aws_use_path_style,
            'MAIL_MAILER'                 => $this->mail_mailer,
            'MAIL_SCHEME'                 => $this->mail_scheme,
            'MAIL_HOST'                   => $this->mail_host,
            'MAIL_PORT'                   => $this->mail_port,
            'MAIL_USERNAME'               => $this->mail_username,
            'MAIL_PASSWORD'               => $this->mail_password,
            'MAIL_FROM_ADDRESS'           => $this->mail_from_address,
            'MAIL_FROM_NAME'              => $this->mail_from_name,
        ]);

        // Clear config cache so new keys take effect immediately
        \Artisan::call('config:clear');

        Notification::make()
            ->title('Settings saved!')
            ->success()
            ->send();
    }

    private function updateEnv(array $values): void
    {
        $envPath = base_path('.env');

        if (!is_writable($envPath)) {
            Notification::make()
                ->title('Cannot write .env file')
                ->body('The .env file is not writable. Please update mail credentials manually in the .env file on your server.')
                ->warning()
                ->persistent()
                ->send();
            return;
        }

        $content = file_get_contents($envPath);

        foreach ($values as $key => $value) {
            if (preg_match("/^{$key}=.*/m", $content)) {
                $content = preg_replace(
                    "/^{$key}=.*/m",
                    "{$key}={$value}",
                    $content
                );
            } else {
                $content .= "\n{$key}={$value}";
            }
        }

        file_put_contents($envPath, $content);
    }
}
