<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-[#1E3A8A] rounded-lg font-semibold text-sm text-white hover:bg-navy-800 active:bg-navy-900 focus:outline-none focus:ring-2 focus:ring-sky-500/40 focus:ring-offset-2 disabled:opacity-60 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
