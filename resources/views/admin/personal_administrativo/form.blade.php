{{-- CU24: Captura persona, rol administrativo y acceso al sistema. --}}
<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label>CI <span class="text-danger">*</span></label>
            <input type="text" name="ci" class="form-control @error('ci') is-invalid @enderror"
                   value="{{ old('ci', $personalAdministrativo->ci ?? '') }}" required>
            @error('ci') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label>Rol <span class="text-danger">*</span></label>
            <select name="id_rol" class="form-control @error('id_rol') is-invalid @enderror" required>
                <option value="">-- Seleccionar --</option>
                @foreach ($rolesAdministrativos as $idRol => $nombreRol)
                    <option value="{{ $idRol }}" {{ (int) old('id_rol', $personalAdministrativo->id_rol ?? '') === (int) $idRol ? 'selected' : '' }}>
                        {{ $nombreRol }}
                    </option>
                @endforeach
            </select>
            @error('id_rol') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label>Genero</label>
            <select name="genero" class="form-control @error('genero') is-invalid @enderror">
                <option value="">-- Seleccionar --</option>
                <option value="M" {{ old('genero', $personalAdministrativo->genero ?? '') === 'M' ? 'selected' : '' }}>Masculino</option>
                <option value="F" {{ old('genero', $personalAdministrativo->genero ?? '') === 'F' ? 'selected' : '' }}>Femenino</option>
            </select>
            @error('genero') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label>Fecha de nacimiento <span class="text-danger">*</span></label>
            <input type="date" name="fecha_nac" class="form-control @error('fecha_nac') is-invalid @enderror"
                   value="{{ old('fecha_nac', isset($personalAdministrativo) ? optional($personalAdministrativo->fecha_nac)->format('Y-m-d') : '') }}" required>
            @error('fecha_nac') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label>Nombre <span class="text-danger">*</span></label>
            <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
                   value="{{ old('nombre', $personalAdministrativo->nombre ?? '') }}" required>
            @error('nombre') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Apellido paterno <span class="text-danger">*</span></label>
            <input type="text" name="ap_paterno" class="form-control @error('ap_paterno') is-invalid @enderror"
                   value="{{ old('ap_paterno', $personalAdministrativo->ap_paterno ?? '') }}" required>
            @error('ap_paterno') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Apellido materno</label>
            <input type="text" name="ap_materno" class="form-control @error('ap_materno') is-invalid @enderror"
                   value="{{ old('ap_materno', $personalAdministrativo->ap_materno ?? '') }}">
            @error('ap_materno') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label>Telefono</label>
            <input type="text" name="telefono" class="form-control @error('telefono') is-invalid @enderror"
                   value="{{ old('telefono', $personalAdministrativo->telefono ?? '') }}">
            @error('telefono') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Correo electronico</label>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email', $personalAdministrativo->email ?? '') }}">
            @error('email') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Direccion</label>
            <input type="text" name="direccion" class="form-control @error('direccion') is-invalid @enderror"
                   value="{{ old('direccion', $personalAdministrativo->direccion ?? '') }}">
            @error('direccion') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>
</div>

<hr>
<h5 class="mb-3 text-success">
    <i class="fas fa-key mr-1"></i>
    Datos de acceso al sistema
</h5>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label>Usuario <span class="text-danger">*</span></label>
            <input type="text" name="username" class="form-control @error('username') is-invalid @enderror"
                   value="{{ old('username', $personalAdministrativo->username ?? '') }}" required>
            @error('username') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>{{ isset($personalAdministrativo) ? 'Nueva contrasena' : 'Contrasena' }} @if (! isset($personalAdministrativo)) <span class="text-danger">*</span> @endif</label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" @if (! isset($personalAdministrativo)) required @endif>
            @if (isset($personalAdministrativo))
                <small class="form-text text-muted">Deje este campo vacio para mantener la contrasena actual.</small>
            @endif
            @error('password') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>{{ isset($personalAdministrativo) ? 'Confirmar nueva contrasena' : 'Confirmar contrasena' }} @if (! isset($personalAdministrativo)) <span class="text-danger">*</span> @endif</label>
            <input type="password" name="password_confirmation" class="form-control" @if (! isset($personalAdministrativo)) required @endif>
        </div>
    </div>
</div>
