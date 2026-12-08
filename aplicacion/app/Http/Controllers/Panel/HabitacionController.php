<?php

namespace App\Http\Controllers\Panel;

use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HabitacionController extends Controller
{
    public function index(Request $request)
    {
        $establecimientoId = $request->user()->establishment_id;

        $habitaciones = DB::table('rooms')
            ->join('room_types', 'rooms.room_type_id', '=', 'room_types.id')
            ->where('rooms.establishment_id', $establecimientoId)
            ->orderBy('rooms.number')
            ->get([
                'rooms.number',
                'room_types.name as room_type_name',
                'rooms.operational_status',
            ]);

        return view('panel.habitaciones.index', ['habitaciones' => $habitaciones]);
    }
}
