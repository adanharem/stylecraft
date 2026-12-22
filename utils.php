<?php




function verificar_password($password, $hash) {
    
    if (strpos($hash, 'pbkdf2:sha256:') === 0 || strpos($hash, 'scrypt:') === 0) {
        $parts = explode('$', $hash);
        if (count($parts) === 3) {
            $algorithm_info = $parts[0]; 
            $salt = $parts[1];
            $stored_hash = $parts[2];
            
            $algo_parts = explode(':', $algorithm_info);
            
            if ($algo_parts[0] === 'pbkdf2' && $algo_parts[1] === 'sha256') {
                $iterations = isset($algo_parts[2]) ? (int)$algo_parts[2] : 600000;
                
                $calculated_hash = hash_pbkdf2("sha256", $password, $salt, $iterations, 0, true);
                
                
                
                $calculated_hex = bin2hex($calculated_hash);
                
                if (hash_equals($stored_hash, $calculated_hex)) {
                    return true;
                }
            }
        }
        
        
        
        
        
    }
    
    
    if (password_verify($password, $hash)) {
        return true;
    }
    
    return false;
}

function generar_password_hash($password) {
    
    return password_hash($password, PASSWORD_BCRYPT);
}
?>
