<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

// Pagination variables
$per_page = 20;
$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($paged - 1) * $per_page;

// Filtering variables
$search_name = isset($_GET['search_name']) ? sanitize_text_field($_GET['search_name']) : '';
$filter_status = isset($_GET['filter_status']) ? sanitize_text_field($_GET['filter_status']) : '';

// Sorting variables
$orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'client_name';
$order = isset($_GET['order']) && strtolower($_GET['order']) === 'desc' ? 'DESC' : 'ASC';
$next_order = $order === 'ASC' ? 'desc' : 'asc';

// Build WHERE clause
$where_clauses = ["1=1"];
$query_args = [];

if ( $search_name !== '' ) {
    $where_clauses[] = "c.client_name LIKE %s";
    $query_args[] = '%' . $wpdb->esc_like($search_name) . '%';
}
if ( $filter_status !== '' ) {
    $where_clauses[] = "c.status = %s";
    $query_args[] = $filter_status;
}

$where_sql = implode(' AND ', $where_clauses);

// Build ORDER BY clause
$allowed_orderby = ['client_name', 'total_plans', 'total_qrs'];
$order_sql = "c.client_name ASC";
if ( in_array($orderby, $allowed_orderby) ) {
    $order_sql = "$orderby $order";
}

// Get total items for pagination
$count_query = "SELECT COUNT(c.client_id) FROM wp_clients c WHERE $where_sql";
if ( !empty($query_args) ) {
    $total_items = $wpdb->get_var( $wpdb->prepare($count_query, $query_args) );
} else {
    $total_items = $wpdb->get_var( $count_query );
}
$total_pages = ceil($total_items / $per_page);

// Fetch items
$query = "
    SELECT c.client_id, c.client_name, c.contact_person_email, c.contact_person_phone, c.status,
           COUNT(DISTINCT cp.client_plan_id) as total_plans,
           COUNT(DISTINCT q.qr_id) as total_qrs,
           COUNT(DISTINCT CASE WHEN q.status = 'activated' THEN q.qr_id END) as activated_qrs,
           COUNT(DISTINCT CASE WHEN q.status = 'deactivated' THEN q.qr_id END) as suspended_qrs
    FROM wp_clients c
    LEFT JOIN wp_client_plans cp ON c.client_id = cp.client_id AND cp.status = 'active'
    LEFT JOIN wp_qr_codes q ON c.client_id = q.client_id
    WHERE $where_sql
    GROUP BY c.client_id
    ORDER BY $order_sql
    LIMIT %d OFFSET %d
";

$fetch_args = array_merge($query_args, [$per_page, $offset]);
$clients = $wpdb->get_results( $wpdb->prepare($query, $fetch_args) );

// Helper for generating sort URLs
if(!function_exists("get_sort_url")) { function get_sort_url($column, $current_orderby, $next_order) {
    $args = $_GET;
    $args['orderby'] = $column;
    $args['order'] = ($current_orderby === $column) ? $next_order : 'asc';
    $args['paged'] = 1;
    return (!is_admin() && isset($GLOBALS["qr_erp_frontend_url"]) ? $GLOBALS["qr_erp_frontend_url"] : admin_url("admin.php")) . "?" . http_build_query($args); }
}
?>
<div class="wrap qr-erp-wrap">
    <div class="qr-page-header"><h1>Clients & Subscriptions</h1><a href="<?php echo esc_url(qr_erp_get_url("clients", ["action"=>"add"])); ?>" class="button button-primary">Add New Client</a></div>
    
    <div class="qr-erp-filters" style="margin-bottom: 15px; background: #fff; padding: 15px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <form method="GET">
            <?php if(!is_admin() && isset($GLOBALS["qr_erp_frontend_url"])): ?><input type="hidden" name="qr_view" value="clients"><?php else: ?><input type="hidden" name="page" value="qr-erp-clients"><?php endif; ?>
            <label style="margin-right: 10px;">
                <strong>Search Name:</strong>
                <input type="text" name="search_name" value="<?php echo esc_attr($search_name); ?>" placeholder="Enter client name...">
            </label>
            <label style="margin-right: 10px;">
                <strong>Status:</strong>
                <select name="filter_status">
                    <option value="">All Statuses</option>
                    <option value="active" <?php selected($filter_status, 'active'); ?>>Active</option>
                    <option value="inactive" <?php selected($filter_status, 'inactive'); ?>>Inactive</option>
                </select>
            </label>
            <button type="submit" class="button button-primary">Filter</button>
            <a href="<?php echo esc_url(qr_erp_get_url("clients")); ?>" class="button">Reset</a>
        </form>
    </div>
    <div class="qr-erp-card">
        <table class="qr-erp-table">
            <thead>
                                    <tr>
                        <th style="width: 40px; text-align:center;"><input type="checkbox" id="select-all-clients"></th>
                        <th>Client Name</th>
                    <th>Contact Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>
                        <a href="<?php echo esc_url(get_sort_url('total_plans', $orderby, $next_order)); ?>" style="text-decoration: none; color: inherit;">
                            Active Plans <?php if($orderby == 'total_plans') echo $order == 'DESC' ? '?' : '?'; else echo '?'; ?>
                        </a>
                    </th>
                    <th>
                        <a href="<?php echo esc_url(get_sort_url('total_qrs', $orderby, $next_order)); ?>" style="text-decoration: none; color: inherit;">
                            Total QRs Allocated <?php if($orderby == 'total_qrs') echo $order == 'DESC' ? '?' : '?'; else echo '?'; ?>
                        </a>
                    </th>
                    <th>Total QRs Activated</th>
                    <th>Total QRs Suspended</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty($clients) ) : ?>
                    <tr><td colspan="8">No clients found.</td></tr>
                <?php else : ?>
                    <?php foreach ( $clients as $client ) : ?>
                        <tr>
                            <td>
                                <strong>
                                    <a href="<?php echo esc_url(qr_erp_get_url("clients", ["action"=>"view", "id"=>$client->client_id])); ?>">
                                        <?php echo esc_html( $client->client_name ); ?>
                                    </a>
                                </strong>
                            </td>
                            <td><?php echo esc_html( $client->contact_person_email ); ?></td>
                            <td><?php echo esc_html( $client->contact_person_phone ); ?></td>
                            <td>
                                <span class="qr-erp-badge badge-<?php echo esc_attr( $client->status ); ?>">
                                    <?php echo ucfirst( esc_html( $client->status ) ); ?>
                                </span>
                            </td>
                            <td><a href="#" class="view-client-plan-summary" data-client-id="<?php echo $client->client_id; ?>" style="font-weight:bold;"><?php echo absint( $client->total_plans ); ?></a></td>
                            <td><a href="#" class="view-client-plan-summary" data-client-id="<?php echo $client->client_id; ?>" style="font-weight:bold;"><?php echo absint( $client->total_qrs ); ?></a></td>
                            <td><a href="#" class="view-client-plan-summary" data-client-id="<?php echo $client->client_id; ?>" style="font-weight:bold;"><?php echo absint( $client->activated_qrs ); ?></a></td>
                            <td><a href="#" class="view-client-plan-summary" data-client-id="<?php echo $client->client_id; ?>" style="font-weight:bold;"><?php echo absint( $client->suspended_qrs ); ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <?php if ( $total_pages > 1 ) : ?>
            <div class="tablenav" style="margin-top: 15px; clear: both;">
                <div class="tablenav-pages" style="float: right;">
                    <span class="displaying-num"><?php echo $total_items; ?> items</span>
                    <span class="pagination-links">
                        <?php
                        $page_links = paginate_links( array(
                            'base' => add_query_arg( 'paged', '%#%' ),
                            'format' => '',
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                            'total' => $total_pages,
                            'current' => $paged
                        ) );
                        if ( $page_links ) {
                            echo $page_links;
                        }
                        ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>
    </div>


</div>
<!-- Client Plan Summary Modal -->
<div id="client-drilldown-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:99999;">
    <div style="background:#fff; width:90%; max-width:1100px; margin:50px auto; padding:20px; border-radius:5px; max-height:85vh; overflow-y:auto; position:relative;">
        <span id="close-drilldown-modal" style="position:absolute; top:15px; right:20px; font-size:24px; cursor:pointer; font-weight:bold;">&times;</span>
        <h2 id="drilldown-modal-title" style="margin-top:0; border-bottom:1px solid #ddd; padding-bottom:10px;">Client Plan Summary</h2>
        <div id="drilldown-modal-content">
            <p>Loading...</p>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
        // Bulk Export Checkboxes
    $("#select-all-clients, #select-all-clients-footer").on("change", function() {
        $(".client-checkbox").prop("checked", $(this).prop("checked"));
        $("#select-all-clients").prop("checked", $(this).prop("checked"));
        $("#select-all-clients-footer").prop("checked", $(this).prop("checked"));
    });

    function doBulkExport(format) {
        var selected = [];
        $(".client-checkbox:checked").each(function() {
            selected.push($(this).val());
        });
        
        if (selected.length === 0) {
            alert("Please select at least one client.");
            return;
        }
        
        var url = ajaxurl + '?action=qr_bulk_export_clients&format=' + format + '&client_ids=' + selected.join(',') + '&security=<?php echo wp_create_nonce("qr_generate_nonce"); ?>';
        window.open(url, '_blank');
    }

    $("#bulk-export-csv").on("click", function(e) {
        e.preventDefault();
        doBulkExport('csv');
    });

    $("#bulk-export-pdf").on("click", function(e) {
        e.preventDefault();
        doBulkExport('pdf');
    });

        // Bulk Export Checkboxes
    $("#select-all-clients, #select-all-clients-footer").on("change", function() {
        $(".client-checkbox").prop("checked", $(this).prop("checked"));
        $("#select-all-clients").prop("checked", $(this).prop("checked"));
        $("#select-all-clients-footer").prop("checked", $(this).prop("checked"));
    });

    function doBulkExport(format) {
        var selected = [];
        $(".client-checkbox:checked").each(function() {
            selected.push($(this).val());
        });
        
        if (selected.length === 0) {
            alert("Please select at least one client.");
            return;
        }
        
        var url = ajaxurl + '?action=qr_bulk_export_clients&format=' + format + '&client_ids=' + selected.join(',') + '&security=<?php echo wp_create_nonce("qr_generate_nonce"); ?>';
        window.open(url, '_blank');
    }

    $("#bulk-export-csv").on("click", function(e) {
        e.preventDefault();
        doBulkExport('csv');
    });

    $("#bulk-export-pdf").on("click", function(e) {
        e.preventDefault();
        doBulkExport('pdf');
    });

    // Open Summary Modal
    $(document).on("click", ".view-client-plan-summary", function(e) {
        e.preventDefault();
        var clientId = $(this).data("client-id");
        
        $("#drilldown-modal-title").text("Client Plan Summary");
        $("#drilldown-modal-content").html("<p>Loading...</p>");
        $("#client-drilldown-modal").show();
        
        $.post(ajaxurl, {
            action: 'qr_get_client_plan_summary',
            client_id: clientId,
            security: '<?php echo wp_create_nonce("qr_generate_nonce"); ?>'
        }).done(function(res) {
            if (res.success) {
                $("#drilldown-modal-content").html(res.data.html);
            } else {
                $("#drilldown-modal-content").html("<p style='color:red;'>Error loading data.</p>");
            }
        }).fail(function(xhr) {
            $("#drilldown-modal-content").html("<p style='color:red;'>AJAX Error: " + xhr.status + " - " + xhr.statusText + "</p>");
        });
    });

    // Drill down to detailed QR list
    $(document).on("click", ".view-client-qr-details", function(e) {
        e.preventDefault();
        var clientId = $(this).data("client-id");
        var planId = $(this).data("plan-id");
        var filter = $(this).data("filter");
        
        $("#drilldown-modal-title").html('<a href="#" class="view-client-plan-summary" data-client-id="'+clientId+'" style="margin-right:15px; text-decoration:none;">&larr; Back to Summary</a> Detailed QR List (' + filter + ')');
        $("#drilldown-modal-content").html("<p>Loading details...</p>");
        
        $.post(ajaxurl, {
            action: 'qr_get_client_qr_details',
            client_id: clientId,
            plan_id: planId,
            filter: filter,
            security: '<?php echo wp_create_nonce("qr_generate_nonce"); ?>'
        }).done(function(res) {
            if (res.success) {
                $("#drilldown-modal-content").html(res.data.html);
            } else {
                $("#drilldown-modal-content").html("<p style='color:red;'>Error loading data.</p>");
            }
        }).fail(function(xhr) {
            $("#drilldown-modal-content").html("<p style='color:red;'>AJAX Error: " + xhr.status + " - " + xhr.statusText + "</p>");
        });
    });

    $("#close-drilldown-modal").on("click", function() {
        $("#client-drilldown-modal").hide();
    });
});
</script>