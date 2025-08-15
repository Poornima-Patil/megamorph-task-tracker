<?php
namespace App\Filament\Resources\TaskGroupResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Resources\TaskTemplateResource;

class TaskTemplatesRelationManager extends RelationManager
{
    protected static string $relationship = 'taskTemplates';

    public function form(Form $form): Form
    {
        return $form->schema(\App\Filament\Resources\TaskTemplateResource::getFormSchema());
    }
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data) {
                        $data['is_template'] = true;
                        if (
                            !empty($data['is_renewal']) &&
                            !empty($data['expiry_date']) &&
                            !empty($data['renewal_lead_days'])
                        ) {
                            $date = \Carbon\Carbon::parse($data['expiry_date'])->subDays($data['renewal_lead_days'])->toDateString();
                            $data['start_date'] = $date;
                            $data['repeat_date'] = $date;
                        }


                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function ($record, $livewire) {
                        // Detach from the pivot table before deleting
                        $livewire->getOwnerRecord()->taskTemplates()->detach($record->id);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

}
