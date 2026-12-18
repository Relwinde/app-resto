<?php

namespace App\Livewire\Notifications;

use App\Services\Notifications\Alertes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Cloche du header : badge des non lues et dernières notifications.
 * Interrogée toutes les 30 s ; une notification arrivée depuis le dernier passage s'affiche aussi en toast.
 */
class Cloche extends Component
{
    private const NB_DERNIERES = 8;

    /** Date de la plus récente notification déjà signalée en toast. */
    public string $vuJusqua = '';

    public function mount(): void
    {
        $this->vuJusqua = now()->toDateTimeString();

        // Échéances fournisseurs : vérifiées une fois par jour, au premier affichage de la cloche,
        // pour que les alertes partent même si la tâche planifiée (cron) n'est pas configurée.
        if (Cache::add('echeances-approvisionnements-'.today()->toDateString(), true, now()->endOfDay())) {
            Alertes::echeancesApprovisionnements();
        }
    }

    public function verifier(): void
    {
        $nouvelles = auth()->user()->unreadNotifications()
            ->where('created_at', '>', $this->vuJusqua)
            ->get();

        if ($nouvelles->isEmpty()) {
            return;
        }

        $this->vuJusqua = $nouvelles->max('created_at')->toDateTimeString();

        $message = $nouvelles->count() === 1
            ? $nouvelles->first()->data['titre'].' — '.$nouvelles->first()->data['message']
            : $nouvelles->count().' nouvelles notifications.';

        $this->dispatch('notify', message: $message, type: 'info');
    }

    public function ouvrir(string $id): void
    {
        $notification = auth()->user()->notifications()->find($id);
        if (! $notification) {
            return;
        }

        $notification->markAsRead();
        $this->dispatch('notifications-maj');

        if ($url = $notification->data['url'] ?? null) {
            $this->redirect($url, navigate: true);
        }
    }

    public function toutMarquerLu(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
        $this->dispatch('notifications-maj');
    }

    #[On('notifications-maj')]
    public function render()
    {
        $user = auth()->user();

        return view('livewire.notifications.cloche', [
            'nonLues'   => $user->unreadNotifications()->count(),
            'dernieres' => $user->notifications()->latest()->limit(self::NB_DERNIERES)->get(),
        ]);
    }

    /** « il y a 5 minutes », en français quelle que soit la locale de l'application. */
    public static function depuis(Carbon $date): string
    {
        return $date->locale('fr')->diffForHumans();
    }
}
