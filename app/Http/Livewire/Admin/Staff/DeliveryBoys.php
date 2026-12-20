<?php

namespace App\Http\Livewire\Admin\Staff;

use App\Models\DeliveryAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class DeliveryBoys extends Component
{
    public $userId;
    public $name;
    public $email;
    public $phone;
    public $password;
    public $is_active = 1;

    public function render()
    {
        $deliveryBoys = User::where('user_type', User::TYPE_DELIVERY)->orderBy('name')->get();
        $assignedCounts = DeliveryAssignment::selectRaw('delivery_user_id, count(*) as total')
            ->where('is_current', 1)
            ->groupBy('delivery_user_id')
            ->pluck('total', 'delivery_user_id');

        return view('livewire.admin.staff.delivery-boys', [
            'deliveryBoys' => $deliveryBoys,
            'assignedCounts' => $assignedCounts,
        ])->layout('layouts.app');
    }

    public function save()
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email'.($this->userId ? ','.$this->userId : ''),
            'phone' => 'required|string|max:40',
            'is_active' => 'boolean',
        ];
        if (!$this->userId) {
            $rules['password'] = 'required|string|min:8';
        } elseif ($this->password !== '') {
            $rules['password'] = 'string|min:8';
        }
        $this->validate($rules);

        if ($this->userId) {
            $user = User::where('id', $this->userId)
                ->where('user_type', User::TYPE_DELIVERY)
                ->firstOrFail();
        } else {
            $user = new User();
            $user->user_type = User::TYPE_DELIVERY;
            $user->created_by = Auth::id();
        }

        $user->name = $this->name;
        $user->email = $this->email;
        $user->phone = $this->phone;
        $user->is_active = $this->is_active ? 1 : 0;
        if ($this->password !== '') {
            $user->password = Hash::make($this->password);
        }
        $user->save();
        $this->resetForm();
    }

    public function edit($id)
    {
        $user = User::where('id', $id)->where('user_type', User::TYPE_DELIVERY)->firstOrFail();
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone;
        $this->is_active = (int) $user->is_active;
        $this->password = '';
    }

    public function toggle($id)
    {
        $user = User::where('id', $id)->where('user_type', User::TYPE_DELIVERY)->firstOrFail();
        $user->is_active = (int) $user->is_active === 1 ? 0 : 1;
        $user->save();
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['userId', 'name', 'email', 'phone', 'password']);
        $this->is_active = 1;
    }
}
