<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Models\KPI;
use App\Models\KPIRating;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;

class AuditUserRatings extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    public ?int $user_id = null;
    public array $ratings = [];

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static string $view = 'filament.pages.audit-user-ratings';
    protected static ?string $title = 'Audit User Ratings';
    protected static ?string $navigationGroup = 'Audit Management';

    public function mount(): void
    {
        // No need to fill form here, as nothing is selected yet
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('User')
                    ->options(User::all()->pluck('name', 'id'))
                    ->reactive()
                    ->afterStateUpdated(fn ($state) => $this->loadRatings($state))
                    ->required(),
                Forms\Components\Repeater::make('ratings')
                    ->label('KPI Ratings')
                    ->schema([
                        Forms\Components\Hidden::make('kpi_id'),
                        Forms\Components\TextInput::make('kpi_name')
                            ->label('KPI')
                            ->disabled(),
                        Forms\Components\TextInput::make('weightage')
                            ->label('Weightage')
                            ->disabled(),
                        Forms\Components\TextInput::make('rating')
                            ->label('Rating')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                    ])
                    ->columns(4)
                    ->addable(false)
                    ->deletable(false)
                    ->default(fn () => $this->ratings),
            ]);
    }

    public function loadRatings($userId)
    {
        $user = User::find($userId);
        if (!$user) {
            $this->ratings = [];
            $this->fillForm();
            return;
        }

        $kpis = KPI::where('designation_id', $user->designation_id)->get();

        $this->ratings = $kpis->map(function ($kpi) use ($userId) {
            $rating = KPIRating::where('user_id', $userId)->where('kpi_id', $kpi->id)->first();
            return [
                'kpi_id' => $kpi->id,
                'kpi_name' => $kpi->name,
                'weightage' => $kpi->weightage,
                'rating' => $rating ? $rating->rating : null,
            ];
        })->toArray();

        $this->fillForm();
    }

    public function fillForm()
    {
        $this->form->fill([
            'user_id' => $this->user_id,
            'ratings' => $this->ratings,
        ]);
    }

    public function submit()
    {
        $data = $this->form->getState();
        foreach ($data['ratings'] as $ratingData) {
            KPIRating::updateOrCreate(
                [
                    'user_id' => $data['user_id'],
                    'kpi_id' => $ratingData['kpi_id'],
                ],
                [
                    'rating' => $ratingData['rating'],
                ]
            );
        }
        Notification::make()
            ->title('Ratings updated!')
            ->success()
            ->send();
    }


    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

     return $user->hasRole('Super Admin') || $user->hasRole('Auditor');
    }

}
