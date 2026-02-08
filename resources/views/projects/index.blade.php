@extends('layout')

@section('content')
<div class="bg-white shadow overflow-hidden sm:rounded-md mt-6">
    <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900">
            Project History
        </h3>
    </div>
    <ul class="divide-y divide-gray-200">
        @foreach($projects as $project)
        <li>
            <a href="{{ route('projects.show', $project) }}" class="block hover:bg-gray-50">
                <div class="px-4 py-4 sm:px-6">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-indigo-600 truncate">
                            Project #{{ $project->id }}
                        </p>
                        <div class="ml-2 flex-shrink-0 flex">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                @if($project->status === 'completed') bg-green-100 text-green-800 
                                @elseif($project->status === 'failed') bg-red-100 text-red-800 
                                @else bg-yellow-100 text-yellow-800 @endif">
                                {{ ucfirst($project->status) }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-2 sm:flex sm:justify-between">
                        <div class="sm:flex">
                            <p class="flex items-center text-sm text-gray-500">
                                {{ $project->nail_count }} Nails
                            </p>
                        </div>
                        <div class="mt-2 flex items-center text-sm text-gray-500 sm:mt-0">
                            <p>
                                {{ $project->created_at->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                </div>
            </a>
        </li>
        @endforeach
        
        @if($projects->isEmpty())
        <li class="px-4 py-8 text-center text-gray-500">
            No projects yet. <a href="{{ route('projects.create') }}" class="text-indigo-600 hover:underline">Create one</a>.
        </li>
        @endif
    </ul>
</div>
@endsection
