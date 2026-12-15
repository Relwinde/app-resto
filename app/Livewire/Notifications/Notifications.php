<?php

namespace App\Livewire\Notifications;

use App\Notifications\AlerteApp;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/** Toutes les notifications de l'utilisateur connecté. */
class Notifications extends Component
{
    use WithPagination;

    /** '' : toutes ; 'non_lues' : seulement les non lues. */
    public string $filtre = '';

    /** '' : toutes les catégories ; sinon une clé de AlerteApp::CATEGORIES. */
    public string $categorie = '';

    public function updating($name): void
    {
        if (in_array($name, ['filtre', 'categorie'], true)) {
            $this->resetPage();
        }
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

    public function basculerLu(string $id): void
    {
        $notification = auth()->user()->notifications()->find($id);
        if (! $notification) {
            return;
        }

        $notification->read_at ? $notification->markAsUnread() : $notification->markAsRead();
        $this->dispatch('notifications-maj');
    }

    public function supprimer(string $id): void
    {
        auth()->user()->notifications()->whereKey($id)->delete();
        $this->dispatch('notifications-maj');
    }

    public function toutMarquerLu(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
        $this->dispatch('notifications-maj');
    }

    public function supprimerLues(): void
    {
        auth()->user()->readNotifications()->delete();
        $this->resetPage();
        $this->dispatch('notifications-maj');
    }

    #[On('notifications-maj')]
    public function render()
    {
        $user = auth()->user();

        $notifications = $user->notifications()
            ->when($this->filtre === 'non_lues', fn ($q) => $q->whereNull('read_at'))
            ->when($this->categorie !== '', fn ($q) => $q->where('data->categorie', $this->categorie))
            ->latest()
            ->paginate(20);

        return view('livewire.notifications.notifications', [
            'notifications' => $notifications,
            'nonLues'       => $user->unreadNotifications()->count(),
            'categories'    => AlerteApp::CATEGORIES,
            'pageHeader'    => [
                'title'       => 'Notifications',
                'subtitle'    => 'Ce qui demande votre attention',
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Notifications'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Notifications']);
    }
}
