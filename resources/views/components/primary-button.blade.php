<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-terracotta border border-transparent rounded-xl font-medium text-xs text-white uppercase tracking-widest hover:bg-terracotta-dark focus:bg-terracotta-dark active:bg-terracotta-dark focus:outline-none focus:ring-2 focus:ring-terracotta focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>

