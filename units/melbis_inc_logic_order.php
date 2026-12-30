<?php
/***************************************************************************************************
 * @version 6.5.1.560 @ 2026-12-30
 * @copyright 2002-2026 Melbis
 * @link https://melbis.com
 * @author Dmytro Kasianov
 **************************************************************************************************
 *
 * Create        - A blank order version
 * Normalize     - The registry over a version
 * Verify        - What the shop refuses
 * Before        - The order as it stands
 * Load          - The version standing now
 *
 * GoodsAdd      - Puts a goods in
 * GoodsRemove   - Takes a goods out
 * GoodsSum      - The sum of the goods
 * GoodsDiscount - The discount of one goods
 * GoodsOption   - The goods options at their defaults
 *
 * OptionSet     - Sets an order option
 *
 * OptionChanged - An option differs from what it was
 *
 **************************************************************************************************/
                          
 
namespace MELBIS_INC_LOGIC_ORDER; 

use MELBIS_INC_LOGIC_COMMON as LOGIC_COMMON;


// ————— Public —————
//==================================================================================================

// Version
//==================================================================================================


/** 
 * Function Create
 **/   
function Create()
{
    $now = MELBIS()->DateTime('now');  
    
    $version = [
        'order_id'            => null, 
        'user_id'             => null, 
        'client_id'           => null,  
        'date_time'           => $now, 
        'total_sum'           => 0,
        'order_code'          => '', 
        'order_version_id'    => null,
        'order_date_time'     => $now 
        ];


    // Client - the registry answers
    //------------------------------
    $version['client'] = [];
    foreach ( MELBIS()->SysFieldValues() as $field )
    {
        // Card-only fields stay out
        if ( $field['order_skip'] ) continue;

        $value = array_column($field['value'], null, 'use_default')[1] ?? [];

        $version['client'][] = [
            'field_id'          => $field['id'],
            'field_skey'        => $field['skey'],
            'field_name'        => $field['name'],
            'field_tindex'      => $field['tindex'],
            'field_tlevel'      => $field['tlevel'],
            'field_absindex'    => $field['absindex'],
            'field_folder'      => $field['folder'],
            'field_kind_key'    => $field['kind_key'],
            'field_spec_key'    => $field['spec_key'],
            'value_id'          => $value['id'] ?? null,
            'value_skey'        => $value['skey'] ?? '',
            'value_code'        => $value['code'] ?? '',
            'value_kind_key'    => $value['kind_key'] ?? '',
            'value_txt'         => $value['name'] ?? ''
            ];
    }


    // Goods 
    //------
    $version['store'] = [];  
    

    // Option, what the shop offers
    //-----------------------------
    $version['option'] = [];
    foreach ( MELBIS()->SysOrderOptionValues() as $option )
    {
        $value = array_column($option['value'], null, 'use_default')[1] ?? [];
        
        $version['option'][] = [
            'option_id'         => $option['id'],
            'option_skey'       => $option['skey'],
            'option_name'       => $option['name'],
            'option_kind_key'   => $option['kind_key'],
            'option_pos'        => $option['pos'],
            'value_id'          => $value['id'] ?? null,
            'value_skey'        => $value['skey'] ?? '',
            'value_name'        => $value['name'] ?? '',
            'value_kind_key'    => $value['kind_key'] ?? '',
            'value_modify_sum'  => LOGIC_COMMON\Price($value['modify_sum'] ?? 0, $value['sum_curr_id'] ?? 0),
            'value_oper_num'    => $value['oper_num'] ?? 0,
            'value_source_num'  => $value['source_num'] ?? 0,
            'notice'            => ''
            ];
    }
    
    return $version;   
}


/** 
 * Function Normalize      
 **/
function Normalize($mUserId, $mVersion)
{ 
    // Default       
    $mVersion['result']['value'] = 'OK';
    $mVersion['result']['message'] = '';           
    
    // Create base template    
    $template = Create();
                   

    // Client fields    
    //--------------
    $field_set = array_column(MELBIS()->SysFieldValues(), null, 'id');
    $fields = array_column($mVersion['client'] ?? [], null, 'field_id');
    foreach ( $template['client'] as &$temp )
    {                                                                              
        if ( !isset($fields[$temp['field_id']]) ) continue;
        
        $field = $fields[$temp['field_id']]; 
        $row = $field_set[$field['field_id']];
        $one = array_column($row['value'], null, 'id')[$field['value_id']] ?? [];
        
        // A row wears own names
        $value = [
            'value_id'          => $one['id'] ?? null,
            'value_skey'        => $one['skey'] ?? '',
            'value_code'        => $one['code'] ?? '',
            'value_txt'         => $one['name'] ?? '',
            'value_kind_key'    => $one['kind_key'] ?? ''
            ];
        
        if ( $row['fixed_set'] == 1 && !isset($value['value_id']) && isset($temp['value_id']) )
        {
            $value = array_merge($value, $temp);
        }
        if ( $row['fixed_set'] == 0 )
        {                                                  
            if ( $value['value_txt'] != $field['value_txt'] )
            {
                $value['value_id'] = null;
                $value['value_skey'] = '';
                $value['value_code'] = '';
                $value['value_kind_key'] = '';
                $value['value_txt'] = $field['value_txt'];                                                
            }                         
        }
        $temp = array_merge($temp, $value);                
    }  
    unset($temp);                 
    $mVersion['client'] = $template['client'];
    

    // Order options   
    //--------------         
    $option_set = array_column(MELBIS()->SysOrderOptionValues(), null, 'id');
    $options = array_column($mVersion['option'] ?? [], null, 'option_id');
    foreach ( $template['option'] as &$temp )
    {                                                                              
        if ( !isset($options[$temp['option_id']]) ) continue;
        
        $option = $options[$temp['option_id']]; 
        $row = $option_set[$option['option_id']];
        $one = array_column($row['value'], null, 'id')[$option['value_id']] ?? [];
        
        // Own names, the shop currency
        $value = [
            'value_id'          => $one['id'] ?? null,
            'value_skey'        => $one['skey'] ?? '',
            'value_name'        => $one['name'] ?? '',
            'value_kind_key'    => $one['kind_key'] ?? '',
            'value_source_num'  => $one['source_num'] ?? 0,
            'value_oper_num'    => $one['oper_num'] ?? 0,
            'value_modify_sum'  => LOGIC_COMMON\Price($one['modify_sum'] ?? 0, $one['sum_curr_id'] ?? 0)
            ];
        
        if ( $row['fixed_set'] == 1 && !isset($value['value_id']) && isset($temp['value_id']) )
        {
            $value = array_merge($value, $temp);
        }
        if ( $row['custom_sum'] != 0 )
        {
            $value['value_modify_sum'] = $option['value_modify_sum'];
        }                                                                  
        if ( $row['fixed_set'] == 0 )
        {                                                  
            if ( $value['value_name'] != $option['value_name'] )
            {
                $value['value_id'] = null;
                $value['value_skey'] = '';                        
                $value['value_kind_key'] = '';
                $value['value_source_num'] = 0;
                $value['value_oper_num'] = 0;                                                
                $value['value_name'] = $option['value_name'];
                if ( $row['custom_sum'] == 0 ) $value['value_modify_sum'] = 0;                                                
            }                         
        }
        $temp['notice'] = $option['notice'];
        $temp = array_merge($temp, $value);                
    }                                                           
    unset($temp);
    $mVersion['option'] = $template['option'];
       
      
    // Store options 
    //--------------        
    $mVersion['store'] = $mVersion['store'] ?? []; 
    if ( !empty($mVersion['store']) )
    {
        // Get options from registry
        $store_option_set = array_column(MELBIS()->SysOrderStoreOptionValues(), null, 'id');
        
        $template_option = GoodsOption();
               
        // Update store options
        foreach ( $mVersion['store'] as &$store )             
        {
            $store_option = $store['store_option'] ?? [];
            unset($store['store_option']);
                                    
            if ( empty($template_option) ) continue;
            
            $template = $template_option;
            $options = array_column($store_option, null, 'option_id');                                     
            foreach ( $template as &$temp )
            {                                               
                if ( !isset($options[$temp['option_id']]) ) continue;
                        
                $option = $options[$temp['option_id']];                   
                $row = $store_option_set[$option['option_id']];
                $one = array_column($row['value'], null, 'id')[$option['value_id']] ?? [];
                
                // Own names, the shop currency
                $value = [
                    'value_id'          => $one['id'] ?? null,
                    'value_skey'        => $one['skey'] ?? '',
                    'value_name'        => $one['name'] ?? '',
                    'value_modify_sum'  => LOGIC_COMMON\Price($one['modify_sum'] ?? 0, $one['sum_curr_id'] ?? 0)
                    ];
                
                if ( $row['fixed_set'] == 1 && !isset($value['value_id']) && isset($temp['value_id']) )
                {
                    $value = array_merge($value, $temp);
                }                                                
                if ( $row['custom_sum'] != 0 )
                {
                    $value['value_modify_sum'] = $option['value_modify_sum'];
                }                                                                  
                if ( $row['fixed_set'] == 0 )
                {                                                  
                    if ( $value['value_name'] != $option['value_name'] )
                    {
                        $value['value_id'] = null;
                        $value['value_skey'] = '';                        
                        $value['value_name'] = $option['value_name'];
                        if ( $row['custom_sum'] == 0 ) $value['value_modify_sum'] = 0;                                                
                    }                         
                }
                $temp['notice'] = $option['notice'];
                $temp = array_merge($temp, $value);
            }                                   
            unset($temp);                                          
            $store['store_option'] = $template;            
        }   
    }
           
    
    return $mVersion;                            
}   


/** 
 * Function Verify
 **/
function Verify($mUserId, $mVersion, $mVersionBefore)
{ 
    // Store options, blocked pairs
    //-----------------------------
    $store_block = MELBIS()->SysOrderStoreOptionBlocks();
    foreach ( $mVersion['store'] as $item )
    {                                                
        if ( !isset($item['store_option']) ) continue;
        
        $chosen = [];
        foreach ( $item['store_option'] as $hash )
        {                                    
            if ( !isset($hash['value_id']) ) continue;
            
            $chosen[(int) $hash['value_id']] = true;
        }
        
        foreach ( $store_block as $block )
        {
            if ( !isset($chosen[$block['value1_id']]) ) continue;
            if ( !isset($chosen[$block['value2_id']]) ) continue;
            
            $mVersion['result']['value'] = 'STORE_OPTION_BLOCK';
            $mVersion['result']['message'] = $item['store_name'].":\r\n".$block['message'];
    
            return $mVersion;
        }
    }                        
         
    
    // Order options, blocked pairs
    //-----------------------------
    $chosen = [];
    foreach ( $mVersion['option'] as $hash )
    {    
        if ( !isset($hash['value_id']) ) continue;
        
        $chosen[(int) $hash['value_id']] = true;
    }                    
    foreach ( MELBIS()->SysOrderOptionBlocks() as $block )
    {
        if ( !isset($chosen[$block['value1_id']]) ) continue;
        if ( !isset($chosen[$block['value2_id']]) ) continue;
        
        $mVersion['result']['value'] = 'OPTION_BLOCK';
        $mVersion['result']['message'] = $block['message'];
        
        return $mVersion;                 
    }                        
       
         
    // Kept for an order created
    //--------------------------
    if ( is_null($mVersion['order_id']) )
    {
        $after = [];
        foreach ( MELBIS()->SysOrderOptionValues() as $one )
        {
            foreach ( $one['value'] as $value )
            {
                if ( $value['after_create'] ) $after[$value['id']] = $value['name'];
            }
        }
        
        foreach ( $mVersion['option'] as $option )
        {
            if ( !isset($after[$option['value_id']]) ) continue;
            
            $mVersion['result']['value'] = 'OPTION_AFTER_CREATE';
            $mVersion['result']['message'] = 'Error, only for an order already created: '.$option['value_name'];
            
            return $mVersion;
        }
        
        $after = [];
        foreach ( MELBIS()->SysOrderStoreOptionValues() as $one )
        {
            foreach ( $one['value'] as $value )
            {
                if ( $value['after_create'] ) $after[$value['id']] = $value['name'];
            }
        }
        
        foreach ( $mVersion['store'] as $item )
        {
            foreach ( $item['store_option'] ?? [] as $option )
            {
                if ( !isset($after[$option['value_id']]) ) continue;
                
                $mVersion['result']['value'] = 'STORE_OPTION_AFTER_CREATE';
                $mVersion['result']['message'] = $item['store_name'].":\r\n".'Error, only for an order already created: '.$option['value_name'];
                
                return $mVersion;
            }
        }
    }
    

    // The rest is the person
    //-----------------------
    if ( is_null($mVersionBefore) ) return $mVersion;
    
    // Load gave nothing back
    if ( empty($mVersionBefore) )
    {
        $mVersion['result']['value'] = 'ORDER_RIGHT';
        $mVersion['result']['message'] = 'Error, no right for this order!';
        
        return $mVersion;
    }
    
    $before = array_column($mVersionBefore['option'], null, 'option_id');
    

    // Asked where an option changed
    //------------------------------
    $option_right = MELBIS()->SysOrderOptionRight($mUserId);
    if ( $option_right !== true )
    {
        // What the version never had stands at the shop default
        $blank = Create();
        $option_default = array_column($blank['option'], null, 'option_id');
        $option_set = MELBIS()->SysOrderOptionValues();
        $option_custom = array_column($option_set, 'custom_sum', 'id');

        foreach ( $mVersion['option'] as $option )
        {
            $option_id = $option['option_id'];
            $one = $before[$option_id] ?? $option_default[$option_id] ?? [];
            $custom_sum = $option_custom[$option_id] ?? 0;

            $changed = OptionChanged($option, $one, $custom_sum);
            if ( !$changed ) continue;

            if ( isset($option_right[$option_id]) ) continue;
            
            $mVersion['result']['value'] = 'OPTION_RIGHT';
            $mVersion['result']['message'] = 'Error, no right to change option: '.$option['option_name'];
            
            return $mVersion;
        }
    }
    

    // The same right, on goods
    //-------------------------
    $store_right = MELBIS()->SysOrderStoreOptionRight($mUserId);
    if ( $store_right !== true )
    {
        // New goods and new options stand at the shop defaults
        $goods_option = GoodsOption();
        $store_default = array_column($goods_option, null, 'option_id');
        $store_option_set = MELBIS()->SysOrderStoreOptionValues();
        $store_custom = array_column($store_option_set, 'custom_sum', 'id');

        $store_before = array_column($mVersionBefore['store'], 'store_option', 'store_id');
        foreach ( $mVersion['store'] as $item )
        {
            $was_set = $store_before[$item['store_id']] ?? [];
            $one_set = array_column($was_set, null, 'option_id');
            foreach ( $item['store_option'] ?? [] as $option )
            {
                $option_id = $option['option_id'];
                $one = $one_set[$option_id] ?? $store_default[$option_id] ?? [];
                $custom_sum = $store_custom[$option_id] ?? 0;

                $changed = OptionChanged($option, $one, $custom_sum);
                if ( !$changed ) continue;

                if ( isset($store_right[$option_id]) ) continue;
                
                $mVersion['result']['value'] = 'STORE_OPTION_RIGHT';
                $mVersion['result']['message'] = $item['store_name'].":\r\n".'Error, no right to change option: '.$option['option_name'];
                
                return $mVersion;
            }
        }
    }
    

    // User order options limit  
    //-------------------------
    // Read live, never cached
    $no_limit = MELBIS()->SysOperRight($mUserId, 'PUT_ORDER_OPTION');
    if ( $no_limit ) return $mVersion;
    
    $was = array_flip(array_filter(array_column($before, 'value_id')));
    $set = [];
    foreach ( $mVersion['option'] as $option )
    {    
        if ( !isset($option['value_id']) ) continue;
        
        $set[(int) $option['value_id']] = true;
    }     
    
    // The rules and the person
    $user = array_column(MELBIS()->SysUsers(), null, 'id')[$mUserId] ?? [];
    $group_id = $user['group_id'] ?? 0;
    
    foreach ( MELBIS()->SysOrderOptionLimits() as $limit )
    {
        if ( !isset($was[$limit['was_value_id']]) ) continue;
        if ( !isset($set[$limit['set_value_id']]) ) continue;
        
        foreach ( $limit['right'] as $right )
        {
            // His own right or his group's
            $mine = ( $right['user_id'] == $mUserId ) || ( $group_id > 0 && $right['group_id'] == $group_id );
            if ( !$mine ) continue;
            
            $mVersion['result']['value'] = 'OPTION_LIMIT';
            $mVersion['result']['message'] = $limit['message'];
        
            return $mVersion;
        }
    }                 
    
    return $mVersion;                            
}   


/** 
 * Function Before
 **/   
function Before($mUserId, $mVersion)
{
    if ( is_null($mUserId) ) return null;
    // A new order stands at the shop defaults
    if ( is_null($mVersion['order_id']) ) return Create();
    
    return Load($mUserId, $mVersion['order_id']);
}


/** 
 * Function Load      
 **/
function Load($mUserId, $mOrderId)
{ 
    // Get version 
    //------------           
    $command = "SELECT ov.*, 
                       o.code AS order_code, 
                       o.version_id AS order_version_id, 
                       o.date_time AS order_date_time
                  FROM {DBNICK}_orders o
                  JOIN {DBNICK}_orders_version ov 
                    ON o.version_id = ov.id
                 WHERE o.id = :ORDER_ID
               ";  
    $param = [
        'order_id' => $mOrderId
        ];                       
    $version = MELBIS()->SqlSelectFlat(__LINE__, $command, $param);
    if ( !isset($version['id']) ) return [];

    $version['parent_version_id'] = $version['id'];
    $version['parameters'] = 'kDefault';
    $version_id = $version['id']; 
    unset($version['id']);    
                  

    // Get Client 
    //-----------
    $version['client'] = [];
    $command = "SELECT *
                  FROM {DBNICK}_orders_client_field 
                 WHERE version_id = :VERSION_ID
              ORDER BY field_absindex, id
               ";    
    $param = [
        'version_id' => $version_id
        ];                         
    $fields = MELBIS()->SqlSelect(__LINE__, $command, $param);
    foreach ( $fields as $field ) 
    {
        unset($field['id']);
        unset($field['version_id']);
        $version['client'][] = $field;        
    }      
    

    // Get goods options
    //------------------
    $command = "SELECT *
                  FROM {DBNICK}_orders_store_option
                 WHERE version_id = :VERSION_ID
              ORDER BY option_pos, id
               ";
    $param = [
        'version_id' => $version_id
        ];
    $options = MELBIS()->SqlSelect(__LINE__, $command, $param);
    $store_options = [];
    foreach ( $options as $option )
    {
        $store_id = $option['order_store_id'];
        unset($option['id']);
        unset($option['version_id']);
        unset($option['order_store_id']);
        $store_options[$store_id][] = $option;
    }


    // Get Goods
    //----------
    $version['store'] = [];
    $command = "SELECT *
                  FROM {DBNICK}_orders_store
                 WHERE version_id = :VERSION_ID
              ORDER BY pos, id
               ";
    $param = [
        'version_id' => $version_id
        ];
    $stores = MELBIS()->SqlSelect(__LINE__, $command, $param);
    foreach ( $stores as $store )
    {
        $store_id = $store['id'];
        unset($store['id']);
        unset($store['version_id']);
        $store['store_option'] = $store_options[$store_id] ?? [];
        $version['store'][] = $store;
    }
    

    // Get Options  
    //------------
    $version['option'] = [];
    $command = "SELECT *
                  FROM {DBNICK}_orders_option 
                 WHERE version_id = :VERSION_ID
              ORDER BY option_pos, id
               ";     
    $param = [
        'version_id' => $version_id
        ];                          
    $options = MELBIS()->SqlSelect(__LINE__, $command, $param);
    foreach ( $options as $option ) 
    {
        unset($option['id']);
        unset($option['version_id']);
        $version['option'][] = $option;        
    }                     
    
    // One granted value is enough
    if ( !is_null($mUserId) )
    {
        $allow = MELBIS()->SysOrderRight($mUserId);
        if ( $allow !== true )
        {
            $allow = array_flip($allow);
            $mine = false;
            foreach ( $version['option'] ?? [] as $option )
            {
                if ( !isset($allow[$option['value_id']]) ) continue;
                
                $mine = true;
                break;
            }
            
            if ( !$mine ) return [];
        }
    }
    
    return $version;                            
}    


// Goods
//==================================================================================================


/** 
 * Function GoodsAdd
 **/   
function GoodsAdd($mVersion, $mStoreId, $mAmount = 1, $mPriceOut = 0)
{
    // A version without its lists
    $mVersion['store'] = $mVersion['store'] ?? [];

    // Below one adds nothing
    if ( $mAmount < 1 ) return $mVersion;

    // Store exists?                      
    $rows = count($mVersion['store']); 
    for ( $i = 0; $i <= $rows - 1; $i++ )
    {                        
        $item = &$mVersion['store'][$i];
        if ( $item['store_id'] == $mStoreId ) 
        {            
            $item['amount'] += $mAmount;
            
            return $mVersion;
        }            
    }
             
    // Get Goods
    $command = "SELECT id AS store_id, 
                       provider_id AS store_provider_id, 
                       brand_id AS store_brand_id, 
                       pprice AS store_pprice, 
                       rprice AS store_rprice, 
                       price AS store_price, 
                       price2 AS store_price2, 
                       price3 AS store_price3, 
                       how AS store_how, 
                       code_shop AS store_code_shop, 
                       code_prov AS store_code_prov, 
                       code_made AS store_code_made, 
                       meas AS store_meas, 
                       name AS store_name, 
                       kind_key AS store_kind_key, 
                       status_key AS store_status_key, 
                       state_key AS store_state_key, 
                       min_order AS store_min_order, 
                       step_order AS store_step_order, 
                       pprice_curr_id, 
                       rprice_curr_id, 
                       price_curr_id, 
                       price2_curr_id, 
                       price3_curr_id
                  FROM {DBNICK}_store
                 WHERE id = :STORE_ID
               ";    
    $param = [
        'store_id'  => $mStoreId
        ];               
    $store = MELBIS()->SqlSelectFlat(__LINE__, $command, $param);
    if ( isset($store['store_id']) )
    {
        // Every price its own currency
        $store['recalc'] = 1;
        $store['store_pprice'] = LOGIC_COMMON\Price($store['store_pprice'], $store['pprice_curr_id']);
        $store['store_rprice'] = LOGIC_COMMON\Price($store['store_rprice'], $store['rprice_curr_id']);        
        $store['store_price'] = LOGIC_COMMON\Price($store['store_price'], $store['price_curr_id']);
        $store['store_price2'] = LOGIC_COMMON\Price($store['store_price2'], $store['price2_curr_id']);
        $store['store_price3'] = LOGIC_COMMON\Price($store['store_price3'], $store['price3_curr_id']);

        // No supplier stock chosen
        $store['store_stock_id'] = null;
        $store['out_price'] = $mPriceOut;
        $store['amount'] = $mAmount;
        $store['notice'] = '';
        $store['auto_notice'] = '';                          
        $store['pos'] = count($mVersion['store']) + 1; 
        unset($store['pprice_curr_id']);
        unset($store['rprice_curr_id']);
        unset($store['price_curr_id']);
        unset($store['price2_curr_id']);
        unset($store['price3_curr_id']);
        
        // Goods options from registry
        $store['store_option'] = GoodsOption();
        
        // Add goods
        $mVersion['store'][] = $store;                               
    }   
    
    return $mVersion;
}   


/** 
 * Function GoodsRemove
 **/   
function GoodsRemove($mVersion, $mStoreId)
{    
    // A version without its lists
    $mVersion['store'] = $mVersion['store'] ?? [];

    $key = array_search($mStoreId, array_column($mVersion['store'], 'store_id'));
    if ($key !== false) array_splice($mVersion['store'], $key, 1);      
    
    return $mVersion;
}    


/** 
 * Function GoodsSum
 **/   
function GoodsSum($mVersion, $mPriceType = 'store_price')
{
    return array_reduce(
        $mVersion['store'] ?? [], 
        fn($sum, $item) => $sum + $item[$mPriceType] * $item['amount'], 
        0);
} 


/** 
 * Function GoodsDiscount
 **/   
function GoodsDiscount($mKindKey, $mSum, $mStoreId)
{
    $now = MELBIS()->DateTime('now');
                                   
    $command = "SELECT dr.disc_proc, 
                       dr.from_sum, 
                       dr.sum_curr_id 
                  FROM {DBNICK}_store s 
                  JOIN {DBNICK}_disc_group dg 
                    ON s.disc_group_id = dg.id  
                  JOIN {DBNICK}_disc_rate dr 
                    ON dr.group_id = dg.id
                 WHERE s.id = :STORE_ID 
                   AND dr.kind_key = :KIND_KEY
                   AND dr.begin_time < :NOW
                   AND dr.end_time > :NOW
                 ";                  
    $param = [
        'store_id'  => $mStoreId,
        'kind_key'  => $mKindKey,
        'now'       => $now
        ];                  
    $rates = MELBIS()->SqlSelect(__LINE__, $command, $param); 
    
    // A ladder, the highest wins
    $disc_proc = 0;
    foreach ( $rates as $rate )
    {
        $from_sum = LOGIC_COMMON\Price($rate['from_sum'], $rate['sum_curr_id']);
        if ( $from_sum <= $mSum && $rate['disc_proc'] > $disc_proc ) $disc_proc = $rate['disc_proc'];
    }
    
    return (int) $disc_proc;
}


/**
 * Function GoodsOption
 **/
function GoodsOption()
{
    // Every goods option at its default value
    $option = [];
    foreach ( MELBIS()->SysOrderStoreOptionValues() as $row )
    {
        $value_set = array_column($row['value'], null, 'use_default');
        $one = $value_set[1] ?? [];

        // The shop currency
        $sum = $one['modify_sum'] ?? 0;
        $curr_id = $one['sum_curr_id'] ?? 0;
        $price = LOGIC_COMMON\Price($sum, $curr_id);

        $option[] = [
            'option_id'         => $row['id'],
            'option_skey'       => $row['skey'],
            'option_name'       => $row['name'],
            'option_kind_key'   => $row['kind_key'],
            'option_pos'        => $row['pos'],
            'value_id'          => $one['id'] ?? null,
            'value_skey'        => $one['skey'] ?? '',
            'value_name'        => $one['name'] ?? '',
            'value_modify_sum'  => $price,
            'notice'            => ''
            ];
    }

    return $option;
}


// Options
//==================================================================================================


/** 
 * Function OptionSet   
 **/
function OptionSet($mVersion, $mOptionKey, $mValueKey, $mNotice = '', $mSaveNotice = false)
{ 
    // A version without its lists
    $mVersion['option'] = $mVersion['option'] ?? [];

    // The registry answers every option
    $option_set = array_column(MELBIS()->SysOrderOptionValues(), null, 'skey');
    $value_set = array_column($option_set[$mOptionKey]['value'] ?? [], null, 'skey');
    
    $value = $value_set[$mValueKey] ?? [];
    if ( empty($value) ) return $mVersion;
    
    // Own names, the shop currency
    $hash = [
        'value_id'          => $value['id'],
        'value_skey'        => $value['skey'],
        'value_name'        => $value['name'],
        'value_kind_key'    => $value['kind_key'],
        'value_source_num'  => $value['source_num'],
        'value_oper_num'    => $value['oper_num'],
        'value_modify_sum'  => LOGIC_COMMON\Price($value['modify_sum'] ?? 0, $value['sum_curr_id'])
        ];
    if ( !$mSaveNotice ) $hash['notice'] = $mNotice;
    
    foreach ( $mVersion['option'] as &$option ) 
    {
        if ( $option['option_skey'] != $mOptionKey ) continue;
        
        $option = array_merge($option, $hash);
        break;                
    }
    unset($option);
    
    return $mVersion;               
}


// ————— Private —————
//==================================================================================================


/**
 * Function OptionChanged
 **/
function OptionChanged($mOption, $mWas, $mCustomSum)
{
    $was_id = $mWas['value_id'] ?? null;
    if ( $mOption['value_id'] != $was_id ) return true;

    $was_name = $mWas['value_name'] ?? '';
    if ( $mOption['value_name'] != $was_name ) return true;

    $was_notice = $mWas['notice'] ?? '';
    if ( $mOption['notice'] != $was_notice ) return true;

    // Only a typed sum, the rest follows the registry and the rate
    if ( $mCustomSum == 0 ) return false;

    $was_sum = $mWas['value_modify_sum'] ?? 0;

    return $mOption['value_modify_sum'] != $was_sum;
}

?>