@extends('layout')

@section('content')
<div class="max-w-md mx-auto bg-white rounded-lg shadow overflow-hidden md:max-w-lg">
    <div class="md:flex">
        <div class="w-full">
            <div class="p-4 border-b border-gray-200 bg-gray-50 px-5 py-4">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    New String Art Project
                </h3>
                <p class="mt-1 text-sm text-gray-500">
                    Upload an image to generate circular string art.
                </p>
            </div>
            
            <form action="{{ route('projects.store') }}" method="POST" enctype="multipart/form-data" class="p-6">
                @csrf
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="image">
                        Image (Square preferred)
                    </label>
                    <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="image" name="image" type="file" accept="image/*" required>
                    @error('image')
                        <p class="text-red-500 text-xs italic mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="nail_count">
                        Number of Nails
                    </label>
                    <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="nail_count" name="nail_count" type="number" min="50" max="1000" value="200" required>
                    <p class="text-gray-500 text-xs mt-1">Recommended: 200-300</p>
                    @error('nail_count')
                        <p class="text-red-500 text-xs italic mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end">
                    <button class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                        Upload & Process
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
