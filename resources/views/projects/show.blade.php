@extends('layout')

@section('content')

@if($project->status === 'processing' || $project->status === 'uploaded')
    <meta http-equiv="refresh" content="3">
@endif

<div class="bg-white shadow overflow-hidden sm:rounded-lg">
    <div class="px-4 py-5 sm:px-6 flex justify-between items-center">
        <div>
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                Project #{{ $project->id }}
            </h3>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Nails: {{ $project->nail_count }} | Created: {{ $project->created_at->diffForHumans() }}
            </p>
        </div>
        <div>
            <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full 
                @if($project->status === 'completed') bg-green-100 text-green-800 
                @elseif($project->status === 'failed') bg-red-100 text-red-800 
                @else bg-yellow-100 text-yellow-800 @endif">
                {{ ucfirst($project->status) }}
            </span>
        </div>
    </div>
    
    <div class="border-t border-gray-200 px-4 py-5 sm:p-6">
        @if($project->status === 'completed')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div>
                    <h4 class="text-md font-medium text-gray-700 mb-2">Original Image</h4>
                    <div class="aspect-w-1 aspect-h-1 bg-gray-200 rounded-lg overflow-hidden">
                        <img src="{{ Storage::url($project->original_image_path) }}" alt="Original" class="object-cover w-full h-full">
                    </div>
                </div>
                <div>
                    <h4 class="text-md font-medium text-gray-700 mb-2">String Art Preview</h4>
                    <div class="aspect-w-1 aspect-h-1 bg-gray-200 rounded-lg overflow-hidden border border-gray-300">
                        <img src="{{ Storage::url($project->preview_image_path) }}" alt="Preview" class="object-cover w-full h-full">
                    </div>
                    
                    <div class="mt-4 flex space-x-4">
                        <a href="{{ Storage::url($project->preview_image_path) }}" download class="flex-1 bg-white border border-gray-300 text-gray-700 py-2 px-4 rounded text-center hover:bg-gray-50">
                            Download Image
                        </a>
                        <a href="{{ Storage::url($project->data_file_path) }}" download class="flex-1 bg-indigo-600 border border-transparent text-white py-2 px-4 rounded text-center hover:bg-indigo-700">
                            Download JSON
                        </a>
                    </div>
                </div>
            </div>
        @elseif($project->status === 'failed')
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">Processing Failed</h3>
                <p class="mt-1 text-sm text-gray-500">Something went wrong while generating the string art.</p>
            </div>
        @else
            <div class="text-center py-12">
                <svg class="animate-spin mx-auto h-12 w-12 text-indigo-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">Processing...</h3>
                <p class="mt-1 text-sm text-gray-500">The string art is being generated. This page will refresh automatically.</p>
            </div>
        @endif
    </div>
</div>
@endsection
