@php
    $origCode = strtoupper(trim((string) ($row['original_code'] ?? '')));
    $codeDesc = ($origCode !== '' && isset($icdNames[$origCode])) ? $icdNames[$origCode] : null;
@endphp
<tr>
    <td>
        <select name="codes[{{ $i }}][code_type]" class="form-select form-select-sm">
            @foreach ($codeTypes as $k => $label)
                <option value="{{ $k }}" @selected(($row['code_type'] ?? '') === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="text" name="codes[{{ $i }}][original_code]" value="{{ $row['original_code'] ?? '' }}" class="form-control form-control-sm code-orig" maxlength="10">
        @if ($codeDesc)
            <div class="text-muted text-truncate mt-1" style="font-size:.73rem;max-width:170px" title="{{ $codeDesc }}">{{ $codeDesc }}</div>
        @endif
    </td>
    <td>
        <select name="codes[{{ $i }}][result]" class="form-select form-select-sm code-result">
            <option value="">- เลือก -</option>
            @foreach ($codeResults as $k => $label)
                <option value="{{ $k }}" @selected(($row['result'] ?? '') === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="text" name="codes[{{ $i }}][expected_code]" value="{{ $row['expected_code'] ?? '' }}" class="form-control form-control-sm code-exp" maxlength="10"></td>
    <td>
        <input type="text" name="codes[{{ $i }}][remark]" value="{{ $row['remark'] ?? '' }}" class="form-control form-control-sm">
        <div class="ai-code-hint ai-item-hint mt-1 d-none"></div>
    </td>
    <td><button type="button" class="btn btn-sm btn-outline-danger btn-del-code"><i class="fa-solid fa-xmark"></i></button></td>
</tr>
