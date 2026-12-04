<tr>
    <td>
        <select name="codes[{{ $i }}][code_type]" class="form-select form-select-sm">
            @foreach ($codeTypes as $k => $label)
                <option value="{{ $k }}" @selected(($row['code_type'] ?? '') === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="text" name="codes[{{ $i }}][original_code]" value="{{ $row['original_code'] ?? '' }}" class="form-control form-control-sm code-orig" maxlength="10"></td>
    <td>
        <select name="codes[{{ $i }}][result]" class="form-select form-select-sm code-result">
            <option value="">- เลือก -</option>
            @foreach ($codeResults as $k => $label)
                <option value="{{ $k }}" @selected(($row['result'] ?? '') === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="text" name="codes[{{ $i }}][expected_code]" value="{{ $row['expected_code'] ?? '' }}" class="form-control form-control-sm code-exp" maxlength="10"></td>
    <td><input type="text" name="codes[{{ $i }}][remark]" value="{{ $row['remark'] ?? '' }}" class="form-control form-control-sm"></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger btn-del-code"><i class="fa-solid fa-xmark"></i></button></td>
</tr>
