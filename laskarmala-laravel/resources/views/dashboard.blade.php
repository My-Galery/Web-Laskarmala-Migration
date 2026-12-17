<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard pengelola Pramuka SMKN 49') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <p class="mb-4">{{ __('Login terverifikasi. Pilih modul pengelolaan yang tersedia.') }}</p>
                    <a href="{{ route('admin.dashboard.berita.index') }}" class="inline-flex items-center rounded-xl bg-slate-800 px-4 py-3 font-semibold text-white hover:bg-slate-700">{{ __('Kelola Berita') }}</a>
                    <a href="{{ route('admin.dashboard.hacks.index') }}" class="ml-2 inline-flex items-center rounded-xl bg-slate-800 px-4 py-3 font-semibold text-white hover:bg-slate-700">{{ __('Kelola Hacks') }}</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
