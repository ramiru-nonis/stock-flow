<x-app-layout title="Low Stock">
    <x-slot name="header">
        <x-page-header title="Low Stock" subtitle="Products whose quantity is at or below their own threshold." />
    </x-slot>

    <livewire:low-stock-table />
</x-app-layout>
