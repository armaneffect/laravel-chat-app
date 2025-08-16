<?php

namespace App\Livewire;

use App\Models\ChatMessage;
use App\Models\User;
use App\Events\MessageSent;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Chat extends Component
{
    public $users;
    public $selectedUser;
    public $newMessage;
    public $messages;
    public $loginId;


    public function mount()
    {
        $this->users = User::WhereNot("id", Auth::id())->latest()->get();
        $this->selectedUser = $this->users->first();
        $this->lodeMessages();
        $this->loginId = Auth::id();
    }

    public function selectUser($userId)
    {
        $this->selectedUser = User::find($userId);
        $this->lodeMessages();
    }

    public function lodeMessages()
    {
        $this->messages = ChatMessage::query()
            ->where(function ($q) {
                $q->where("sender_id", Auth::id())
                    ->where("receiver_id", $this->selectedUser->id);
            })->orWhere(function ($q) {
                $q->where("sender_id", $this->selectedUser->id)
                    ->where("receiver_id", Auth::id());
            })->orderBy("id", "asc")->get();
    }

    public function submit()
    {

        if (!$this->newMessage) return;

        $message =  ChatMessage::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $this->selectedUser->id,
            'message' => $this->newMessage,
        ]);

        $this->messages->push($message);

        broadcast(new MessageSent($message));

        // Clear the input
        $this->newMessage = '';
    }

    public function getListeners()
    {
        return [
            "echo-private:chat.{$this->loginId},MessageSent" => "handleMessageSent"
        ];
    }

    public function handleMessageSent($event)
    {
        $this->messages->push(ChatMessage::find($event['id']));
    }


    public function render()
    {
        return view('livewire.chat');
    }
}
