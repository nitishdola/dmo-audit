@extends('dmo.layout.layout')

@section('main_title')

<div class="flex items-center gap-2 text-sm text-slate-400 mb-5">
            <a href="{{ route('dmo.dashboard') }}" class="hover:text-emerald-600"><i class="fas fa-arrow-left mr-1 text-xs"></i> Back to Dashboard</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-600"> Audits </span>
        </div>

<div class="flex flex-wrap items-center justify-between gap-4 mb-7">
            <div>
                <h2 class="text-2xl md:text-3xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-phone-volume text-emerald-600 text-2xl"></i>
                    Beneficiary Audit (Home Visit)
                </h2>
                <p class="text-sm text-slate-500 mt-1">Detailed list of Audits</p>
            </div>
            
        </div>
@endsection
@section('main_content')

@include('dmo.audits._filters', ['type' => 'home', 'route' => 'dmo.audits.beneficiary_audit.all', 'total' => $audits->total()])


        <!-- ========== AUDIT TABLE with requested fields ========== -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <!-- table head -->
                    <thead class="bg-slate-50 text-slate-500 text-xs font-medium border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left">Name</th>
                            <th class="px-6 py-4 text-left">Mobile No</th>
                            <th class="px-6 py-4 text-left">Hospital</th>
                            <th class="px-6 py-4 text-left">Audit date</th>
                            <th class="px-6 py-4 text-left">Remarks</th>
                            <th class="px-6 py-4 text-left">View Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($audits as $k => $v)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-4 font-medium text-slate-800">{{ $v->pmjay_treatment->patient_name }} <br><span class="text-xs italic">{{ $v->pmjay_treatment->member_id }}</span></td>
                            <td class="px-6 py-4 text-slate-600">{{ $v->pmjay_treatment->ben_mobile_no }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $v->pmjay_treatment->hospital->name }}</td>

                            <td class="px-6 py-4 text-slate-600">
                                {{ $v->created_at }}
                            </td>

                            <td class="px-6 py-4 text-slate-600">
                                {{ $v->recommendation }}
                            </td>

                            <td class="px-6 py-4">
                                <a href="{{ route('dmo.audits.beneficiary_audit.show', $v->id) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium
                                        bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition">
                                    <i class="fa-solid fa-eye text-[10px]"></i> View
                                </a>
                            </td>
                        </tr>
                        @endforeach
                        
                    </tbody>
                </table>
            </div>
        </div>
		
<div class="mt-4">{{ $audits->links() }}</div>
@endsection