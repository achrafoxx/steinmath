<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class SiteSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string | \UnitEnum | null $navigationGroup = 'Configuration';

    protected static ?string $navigationLabel = 'Paramètres du Site';

    protected static ?string $title = 'Paramètres du Site';

    protected string $view = 'filament.pages.site-settings';

    protected static ?int $navigationSort = 2;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = SiteSetting::getSettings();
        $state = $settings->toArray();
        if (empty($state['contact_address']) && !empty($state['address'])) {
            $state['contact_address'] = $state['address'];
        }
        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Paramètres')
                    ->tabs([
                        Tab::make('Identité')
                            ->icon('heroicon-o-identification')
                            ->schema([
                                FileUpload::make('site_logo')
                                    ->label('Logo du site')
                                    ->disk('public')
                                    ->directory('settings')
                                    ->image()
                                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/svg+xml', 'image/webp'])
                                    ->maxSize(2048)
                                    ->imagePreviewHeight('100')
                                    ->helperText('Format recommandé: PNG transparent ou SVG, 200x60px'),

                                FileUpload::make('site_favicon')
                                    ->label('Favicon')
                                    ->disk('public')
                                    ->directory('settings')
                                    ->image()
                                    ->acceptedFileTypes(['image/x-icon', 'image/vnd.microsoft.icon', 'image/png'])
                                    ->maxSize(1024)
                                    ->imagePreviewHeight('64')
                                    ->helperText('Format recommandé: ICO ou PNG 32x32px'),
                            ])
                            ->columns(2),

                        Tab::make('Hero & Slider')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                TextInput::make('hero_title')
                                    ->label('Titre principal')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Textarea::make('hero_subtitle')
                                    ->label('Sous-titre')
                                    ->rows(2)
                                    ->maxLength(500)
                                    ->columnSpanFull(),

                                TextInput::make('hero_cta_text')
                                    ->label('Texte du bouton CTA')
                                    ->maxLength(100),

                                TextInput::make('hero_cta_link')
                                    ->label('Lien du bouton CTA')
                                    ->maxLength(255),

                                Repeater::make('slider_images')
                                    ->label('Slides du Carrousel / Bannières')
                                    ->schema([
                                        FileUpload::make('image')
                                            ->label('Image du slide')
                                            ->disk('public')
                                            ->directory('settings/slider')
                                            ->image()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(5120)
                                            ->imagePreviewHeight('120'),

                                        TextInput::make('caption')
                                            ->label('Titre du slide')
                                            ->required()
                                            ->maxLength(100),

                                        TextInput::make('subtitle')
                                            ->label('Sous-titre du slide')
                                            ->maxLength(200),
                                    ])
                                    ->columns(3)
                                    ->addActionLabel('Ajouter un slide')
                                    ->collapsible()
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Tab::make('À Propos')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                TextInput::make('about_title')
                                    ->label('Titre de la page À Propos')
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Textarea::make('about_subtitle')
                                    ->label('Sous-titre')
                                    ->rows(2)
                                    ->maxLength(500)
                                    ->columnSpanFull(),

                                Textarea::make('about_content')
                                    ->label('Contenu détaillé')
                                    ->rows(8)
                                    ->maxLength(10000)
                                    ->helperText('Description complète de la mission, pédagogie et engagement de SteinMath.')
                                    ->columnSpanFull(),

                                FileUpload::make('about_image')
                                    ->label('Image de présentation')
                                    ->disk('public')
                                    ->directory('settings/about')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(5120)
                                    ->imagePreviewHeight('200')
                                    ->helperText('Photo ou illustration représentant les mathématiques / l\'éducation.')
                                    ->columnSpanFull(),

                                Repeater::make('about_stats')
                                    ->label('Chiffres Clés / Statistiques')
                                    ->schema([
                                        TextInput::make('number')
                                            ->label('Chiffre / Valeur (ex: 100%, 13, 500+)')
                                            ->required()
                                            ->maxLength(50),
                                        TextInput::make('label')
                                            ->label('Libellé (ex: Cours Gratuits)')
                                            ->required()
                                            ->maxLength(100),
                                    ])
                                    ->columns(2)
                                    ->addActionLabel('Ajouter une statistique')
                                    ->collapsible()
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Contact')
                            ->icon('heroicon-o-phone')
                            ->schema([
                                TextInput::make('contact_email')
                                    ->label('Adresse Email')
                                    ->email()
                                    ->maxLength(255),

                                TextInput::make('contact_phone')
                                    ->label('Numéro de Téléphone')
                                    ->tel()
                                    ->maxLength(50),

                                TextInput::make('contact_whatsapp')
                                    ->label('Numéro WhatsApp')
                                    ->maxLength(50)
                                    ->helperText('Ex: +212 6 00 00 00 00'),

                                Textarea::make('contact_address')
                                    ->label('Adresse / Localisation')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->helperText('Ex: Casablanca / Rabat, Maroc')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Tab::make('Footer')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Textarea::make('footer_description')
                                    ->label('Description du Footer (sous le logo)')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->columnSpanFull(),

                                TextInput::make('footer_copyright')
                                    ->label('Texte de Copyright')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Réseaux Sociaux')
                            ->icon('heroicon-o-share')
                            ->schema([
                                TextInput::make('social_facebook')
                                    ->label('Facebook (URL)')
                                    ->url()
                                    ->placeholder('https://facebook.com/steinmath')
                                    ->maxLength(255),

                                TextInput::make('social_youtube')
                                    ->label('YouTube (URL)')
                                    ->url()
                                    ->placeholder('https://youtube.com/@steinmath')
                                    ->maxLength(255),

                                TextInput::make('social_instagram')
                                    ->label('Instagram (URL)')
                                    ->url()
                                    ->placeholder('https://instagram.com/steinmath')
                                    ->maxLength(255),

                                TextInput::make('social_tiktok')
                                    ->label('TikTok (URL)')
                                    ->url()
                                    ->placeholder('https://tiktok.com/@steinmath')
                                    ->maxLength(255),

                                TextInput::make('social_whatsapp')
                                    ->label('Lien WhatsApp direct (ou numéro)')
                                    ->placeholder('https://wa.me/212600000000')
                                    ->maxLength(255)
                                    ->helperText('Lien complet wa.me ou numéro'),

                                TextInput::make('social_telegram')
                                    ->label('Telegram (URL)')
                                    ->url()
                                    ->placeholder('https://t.me/steinmath')
                                    ->maxLength(255),
                            ])
                            ->columns(2),

                        Tab::make('Analytics & Scripts')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                TextInput::make('google_analytics_id')
                                    ->label('ID Google Analytics (GA4)')
                                    ->placeholder('G-XXXXXXXXXX')
                                    ->maxLength(50)
                                    ->helperText('Identifiant de mesure GA4 (ex: G-XXXXXXXXXX) pour le suivi d\'audience.'),

                                TextInput::make('google_site_verification')
                                    ->label('Clé Google Search Console')
                                    ->placeholder('Ex: aBcDeFgHiJkLmNoPqRsTuVwXyZ')
                                    ->maxLength(255)
                                    ->helperText('Code de vérification du site pour la Search Console Google.'),

                                Textarea::make('custom_head_scripts')
                                    ->label('Scripts d\'en-tête personnalisés (Google AdSense, etc.)')
                                    ->rows(6)
                                    ->maxLength(10000)
                                    ->helperText('Code HTML/JS injecté directement dans la balise <head> (ex: script de validation ou annonces Google AdSense).')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        if (!empty($data['contact_address'])) {
            $data['address'] = $data['contact_address'];
        }

        $settings = SiteSetting::getSettings();
        $settings->update($data);

        Notification::make()
            ->title('Paramètres sauvegardés avec succès !')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Sauvegarder')
                ->action('save')
                ->color('primary')
                ->icon('heroicon-o-check'),
        ];
    }
}
